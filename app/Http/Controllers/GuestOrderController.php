<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Inventory;
use App\Models\Restaurant;
use App\Notifications\NewOrderPlaced;
use App\Services\Tax\TaxCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GuestOrderController extends Controller
{
    public function index(Restaurant $restaurant, string $table): View
    {
        abort_unless($restaurant->isActive(), 404);

        $categories = $restaurant->menuCategories()
            ->where('is_active', true)
            ->with(['items' => fn ($query) => $query->where('is_available', true)->where('is_sold_out', false)])
            ->get()
            ->filter(fn ($category) => $category->items->isNotEmpty());

        return view('guest.order', [
            'restaurant' => $restaurant,
            'table' => $table,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request, Restaurant $restaurant, string $table): RedirectResponse
    {
        abort_unless($restaurant->isActive(), 404);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:0', 'max:99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $selected = array_values(array_filter(
            $validated['items'],
            fn (array $line) => (int) $line['qty'] > 0,
        ));

        if ($selected === []) {
            throw ValidationException::withMessages([
                'items' => __('Please choose at least one item.'),
            ]);
        }

        $menuItems = $restaurant->menuItems()
            ->whereIn('id', array_column($selected, 'menu_item_id'))
            ->get()
            ->keyBy('id');

        $order = DB::transaction(function () use ($restaurant, $validated, $table, $menuItems, $selected) {
            $lines = [];

            foreach ($selected as $line) {
                $menuItem = $menuItems->get((int) $line['menu_item_id']);

                if ($menuItem === null || ! $menuItem->isOrderable()) {
                    throw ValidationException::withMessages([
                        'items' => __('Sorry, an item you selected is unavailable: :name', [
                            'name' => $menuItem?->name ?? __('unknown item'),
                        ]),
                    ]);
                }

                $qty = (int) $line['qty'];
                $lines[] = [
                    'menu_item_id' => $menuItem->id,
                    'name' => $menuItem->name,
                    'unit_price_paise' => $menuItem->price_paise,
                    'qty' => $qty,
                    'line_total_paise' => $menuItem->price_paise * $qty,
                ];
            }

            $subtotal = array_sum(array_column($lines, 'line_total_paise'));
            $taxRate = (float) ($restaurant->setting('tax_rate') ?? 0);
            $rateInt = (int) $taxRate;
            $regime = TaxCalculator::getRegimeForRestaurant($restaurant);
            $inclusive = $restaurant->tax_mode === 'inclusive';

            if ($taxRate > 0 && $subtotal > 0) {
                $break = app(TaxCalculator::class)->calculate($subtotal, $rateInt, $regime, $inclusive);
                $tax = $break['total_tax'];
                $total = $inclusive ? $subtotal : ($subtotal + $tax);
            } else {
                $tax = 0;
                $total = $subtotal;
            }

            $order = $restaurant->orders()->create([
                'branch_id' => $restaurant->defaultBranch()?->id,
                'type' => OrderType::DineIn,
                'status' => OrderStatus::Pending,
                'table_number' => $table,
                'customer_name' => $validated['customer_name'],
                'notes' => $validated['notes'] ?? null,
                'subtotal_paise' => $subtotal,
                'discount_paise' => 0,
                'tax_paise' => $tax,
                'total_paise' => $total,
            ]);

            $order->forceFill(['code' => '#'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)])->save();

            // Compute tax breakdown for receipt/invoice
            $taxRegime = $regime;
            $taxable = $subtotal;

            $break = app(TaxCalculator::class)->calculate($taxable, $rateInt, $regime, $inclusive);
            $cgst = $break['cgst'];
            $sgst = $break['sgst'];
            $igst = $break['igst'];
            $vat = $break['vat'];

            $invoiceNo = 'INV-'.now()->year.'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);

            $order->forceFill([
                'tax_regime' => $taxRegime,
                'cgst_paise' => $cgst,
                'sgst_paise' => $sgst,
                'igst_paise' => $igst,
                'vat_paise' => $vat,
                'invoice_no' => $invoiceNo,
            ])->save();

            foreach ($lines as $line) {
                $order->items()->create($line);

                $inventory = Inventory::query()
                    ->where('restaurant_id', $restaurant->id)
                    ->where('menu_item_id', $line['menu_item_id'])
                    ->lockForUpdate()
                    ->first();
                if ($inventory) {
                    $newQty = max(0, (int) $inventory->quantity - (int) $line['qty']);
                    $status = $newQty <= 0 ? 'out_of_stock' : ($newQty <= (int) $inventory->reorder_point ? 'low_stock' : 'in_stock');
                    $inventory->update(['quantity' => $newQty, 'status' => $status]);
                }
            }

            return $order;
        });

        $restaurant->members()->get()->each(
            fn ($member) => $member->notify(new NewOrderPlaced($order))
        );

        return redirect()->route('guest.order.confirmation', [
            'restaurant' => $restaurant,
            'table' => $table,
            'order' => $order->id,
        ]);
    }

    public function status(Restaurant $restaurant, string $table, int $order): JsonResponse
    {
        $orderRecord = Order::where('restaurant_id', $restaurant->id)->where('id', $order)->firstOrFail();

        return response()->json([
            'status' => $orderRecord->status->value,
            'status_label' => $orderRecord->status->label(),
        ]);
    }

    public function confirmation(Restaurant $restaurant, string $table, int $order): View
    {
        $orderRecord = Order::where('restaurant_id', $restaurant->id)
            ->where('id', $order)
            ->firstOrFail();

        return view('guest.confirmation', [
            'restaurant' => $restaurant,
            'table' => $table,
            'order' => $orderRecord,
        ]);
    }
}
