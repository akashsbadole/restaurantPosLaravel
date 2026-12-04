<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use App\Models\Restaurant;
use App\Notifications\NewOrderPlaced;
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

            if ($taxRate > 0 && $restaurant->tax_mode === 'exclusive') {
                $tax = (int) round($subtotal * $taxRate / 100);
                $total = $subtotal + $tax;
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
            $taxRate = (float) ($restaurant->setting('tax_rate') ?? 0);
            $taxRegime = 'gst_intra'; // default; later from restaurant->setting('tax_regime')
            $taxable = $subtotal; // discount is always 0 for guest orders

            $cgst = 0;
            $sgst = 0;
            $igst = 0;
            $vat = 0;

            if ($taxRate > 0 && $taxable > 0) {
                $halfRate = (int) ($taxRate / 2);
                $cgst = (int) round($taxable * $halfRate / 100);
                $sgst = (int) round($taxable * $halfRate / 100);
                // Adjust for rounding: ensure cgst + sgst == tax
                $totalBreakdown = $cgst + $sgst;
                if ($totalBreakdown !== $tax) {
                    $diff = $tax - $totalBreakdown;
                    $cgst += $diff;
                }
            }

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
