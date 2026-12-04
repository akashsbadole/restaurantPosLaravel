<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DiningTable;
use App\Models\Inventory;
use App\Models\MenuCategory;
use App\Models\Restaurant;
use App\Notifications\NewOrderPlaced;
use App\Support\CurrentRestaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notification;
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

        $tables = DiningTable::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('is_active', true)
            ->with(['waiter:id,name', 'manager:id,name'])
            ->orderBy('name')
            ->get(['id', 'name', 'waiter_id', 'manager_id']);

        return view('admin.pos.index', [
            'restaurant' => $restaurant,
            'categories' => $categories,
            'looseItems' => $looseItems,
            'types' => OrderType::cases(),
            'tables' => $tables,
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
            'dining_table_id' => ['nullable', 'integer', 'exists:dining_tables,id'],
            'table_number' => ['nullable', 'string', 'max:32'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
            'discount_paise' => ['nullable', 'integer', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', 'in:cash,upi,card'],
            'payment_status' => ['required', 'in:paid,unpaid,partial'],
            'paid_paise' => ['nullable', 'integer', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $type = OrderType::from($validated['type']);
        $table = null;
        if (! empty($validated['dining_table_id'])) {
            $table = DiningTable::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('is_active', true)
                ->firstWhere('id', $validated['dining_table_id']);
            if (! $table) {
                throw ValidationException::withMessages(['dining_table_id' => __('Selected table is invalid.')]);
            }
            $validated['table_number'] = $table->name;
        }

        if ($type === OrderType::DineIn && trim((string) ($validated['table_number'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'table_number' => __('Table number is required for dine-in orders.'),
            ]);
        }

        $menuItems = $restaurant->menuItems()
            ->whereIn('id', array_column($validated['items'], 'menu_item_id'))
            ->get()
            ->keyBy('id');

        $order = DB::transaction(function () use ($restaurant, $validated, $type, $menuItems, $table) {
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

            $paymentStatus = $validated['payment_status'];
            $paid = (int) ($validated['paid_paise'] ?? 0);
            if ($paymentStatus === 'paid') {
                $paid = $total;
            } elseif ($paymentStatus === 'unpaid') {
                $paid = 0;
            } else {
                $paid = min(max($paid, 0), $total);
                if ($paid === 0 || $paid >= $total) {
                    throw ValidationException::withMessages(['paid_paise' => __('Partial payment must be between 0 and total.')]);
                }
            }
            $due = max($total - $paid, 0);

            $order = $restaurant->orders()->create([
                'branch_id' => $this->current->branch()?->id,
                'dining_table_id' => $table?->id,
                'type' => $type,
                'status' => OrderStatus::Pending,
                'table_number' => $validated['table_number'] ?? null,
                'customer_name' => $validated['customer_name'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'subtotal_paise' => $subtotal,
                'discount_paise' => $discount,
                'discount_reason' => $discount > 0 ? ($validated['discount_reason'] ?? null) : null,
                'tax_paise' => $tax,
                'total_paise' => $total,
                'payment_method' => $validated['payment_method'],
                'payment_status' => $paymentStatus,
                'paid_paise' => $paid,
                'due_paise' => $due,
                'settled_at' => $due === 0 ? now() : null,
                'created_by' => $this->current->user()?->id,
                'waiter_id' => $table?->waiter_id,
            ]);

            $order->forceFill(['code' => '#'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)])->save();

            $taxRate = (float) ($restaurant->setting('tax_rate') ?? 0);
            $taxRegime = 'gst_intra';
            $taxableForBreakdown = $subtotal - $discount;
            $cgst = 0;
            $sgst = 0;
            $igst = 0;
            $vat = 0;
            if ($taxRate > 0 && $taxableForBreakdown > 0) {
                $halfRate = $taxRate / 2;
                $cgst = (int) round($taxableForBreakdown * $halfRate / 100);
                $sgst = (int) round($taxableForBreakdown * $halfRate / 100);
                $totalBreakdown = $cgst + $sgst;
                if ($totalBreakdown !== $tax) {
                    $cgst += ($tax - $totalBreakdown);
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

        $this->notifyMembers($restaurant, new NewOrderPlaced($order), $this->current->user()?->id);

        AuditLog::record('order.created', $order, 'POS order created', null, [
            'total_paise' => $order->total_paise,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'due_paise' => $order->due_paise,
            'table_number' => $order->table_number,
        ]);

        return redirect()->route('admin.orders.show', $order)
            ->with('status', __('Order :code created.', ['code' => $order->code]));
    }

    private function notifyMembers(Restaurant $restaurant, Notification $notification, ?int $exceptUserId): void
    {
        $restaurant->members()
            ->when($exceptUserId !== null, fn ($query) => $query->where('users.id', '!=', $exceptUserId))
            ->get()
            ->each(fn ($member) => $member->notify($notification));
    }
}
