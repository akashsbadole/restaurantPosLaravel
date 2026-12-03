<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Support\CurrentRestaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        $categories = $restaurant->menuCategories()
            ->where('is_active', true)
            ->with(['items' => fn ($query) => $query->where('is_available', true)])
            ->get()
            ->filter(fn (MenuCategory $category) => $category->items->isNotEmpty());

        $looseItems = $restaurant->menuItems()
            ->whereNull('category_id')
            ->where('is_available', true)
            ->get();

        return view('admin.pos.index', [
            'restaurant' => $restaurant,
            'categories' => $categories,
            'looseItems' => $looseItems,
            'types' => OrderType::cases(),
            'currency' => $restaurant->currency,
            'taxRate' => (float) ($restaurant->setting('tax_rate') ?? 0),
            'taxMode' => $restaurant->tax_mode,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $restaurant = $this->current->restaurant();

        $validated = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_column(OrderType::cases(), 'value'))],
            'table_number' => ['nullable', 'string', 'max:32'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'discount_paise' => ['nullable', 'integer', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $type = OrderType::from($validated['type']);

        if ($type === OrderType::DineIn && trim((string) ($validated['table_number'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'table_number' => __('Table number is required for dine-in orders.'),
            ]);
        }

        $menuItems = $restaurant->menuItems()
            ->whereIn('id', array_column($validated['items'], 'menu_item_id'))
            ->get()
            ->keyBy('id');

        $order = DB::transaction(function () use ($restaurant, $validated, $type, $menuItems) {
            $lines = [];

            foreach ($validated['items'] as $line) {
                $menuItem = $menuItems->get((int) $line['menu_item_id']);

                if ($menuItem === null || ! $menuItem->isOrderable()) {
                    throw ValidationException::withMessages([
                        'items' => __('A selected item is unavailable or sold out: :name', [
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
                    'notes' => $line['notes'] ?? null,
                    'line_total_paise' => $menuItem->price_paise * $qty,
                ];
            }

            $subtotal = array_sum(array_column($lines, 'line_total_paise'));
            $discount = min((int) ($validated['discount_paise'] ?? 0), $subtotal);
            $taxable = $subtotal - $discount;

            $taxRate = (float) ($restaurant->setting('tax_rate') ?? 0);

            if ($taxRate > 0 && $taxable > 0) {
                if ($restaurant->tax_mode === 'exclusive') {
                    $tax = (int) round($taxable * $taxRate / 100);
                    $total = $taxable + $tax;
                } else {
                    $total = $taxable;
                    $tax = (int) round($taxable - $taxable / (1 + $taxRate / 100));
                }
            } else {
                $tax = 0;
                $total = $taxable;
            }

            $order = $restaurant->orders()->create([
                'branch_id' => $this->current->branch()?->id,
                'type' => $type,
                'status' => OrderStatus::Pending,
                'table_number' => $validated['table_number'] ?? null,
                'customer_name' => $validated['customer_name'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'subtotal_paise' => $subtotal,
                'discount_paise' => $discount,
                'tax_paise' => $tax,
                'total_paise' => $total,
                'created_by' => $this->current->user()?->id,
            ]);

            $order->forceFill(['code' => '#'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)])->save();

            foreach ($lines as $line) {
                $order->items()->create($line);
            }

            return $order;
        });

        return redirect()->route('admin.orders.show', $order)
            ->with('status', __('Order :code created.', ['code' => $order->code]));
    }
}
