<?php

namespace App\Services\Ordering;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Shift;
use App\Services\Inventory\InventoryService;
use App\Services\Tax\TaxCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private InventoryService $inventory,
        private PaymentService $payments,
        private LoyaltyService $loyalty,
    ) {}

    /**
     * Create an order from validated-ish input. Single source of truth for POS, guest,
     * and online flows.
     *
     * @param  array<int, array{menu_item_id: int, qty: int, notes?: string|null, guest_label?: string|null, modifiers?: array<int, int>}>  $lines
     * @param  array<string, mixed>  $meta
     */
    public function create(Restaurant $restaurant, array $lines, array $meta = []): Order
    {
        $clientUuid = $meta['client_uuid'] ?? null;
        if ($clientUuid !== null) {
            $existing = $restaurant->orders()->where('client_uuid', $clientUuid)->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($restaurant, $lines, $meta) {
            $menuItemIds = array_map(fn (array $l) => (int) $l['menu_item_id'], $lines);
            $menuItems = $restaurant->menuItems()->whereIn('id', $menuItemIds)->get()->keyBy('id');

            $optionIds = [];
            foreach ($lines as $line) {
                foreach ($line['modifiers'] ?? [] as $optionId) {
                    $optionIds[] = (int) $optionId;
                }
            }
            $options = ModifierOption::query()
                ->whereIn('id', $optionIds)
                ->with('group')
                ->get()
                ->keyBy('id');

            $prepared = [];
            $subtotal = 0;
            foreach ($lines as $line) {
                $menuItem = $menuItems->get((int) $line['menu_item_id']);
                if ($menuItem === null || ! $menuItem->isOrderable()) {
                    throw ValidationException::withMessages([
                        'items' => __('A selected item is unavailable or sold out: :name', [
                            'name' => $menuItem?->name ?? __('unknown item'),
                        ]),
                    ]);
                }

                $qty = (int) $line['qty'];
                $modifierTotal = 0;
                $modifierLines = [];
                foreach ($line['modifiers'] ?? [] as $optionId) {
                    $option = $options->get((int) $optionId);
                    if ($option === null || $option->group->restaurant_id !== $restaurant->id) {
                        throw ValidationException::withMessages([
                            'items' => __('A selected modifier is invalid.'),
                        ]);
                    }
                    $modifierTotal += (int) $option->price_paise;
                    $modifierLines[] = ['name' => $option->name, 'price_paise' => (int) $option->price_paise, 'modifier_option_id' => $option->id];
                }

                $lineTotal = ((int) $menuItem->price_paise + $modifierTotal) * $qty;
                $subtotal += $lineTotal;

                $prepared[] = [
                    'menu_item_id' => $menuItem->id,
                    'name' => $menuItem->name,
                    'unit_price_paise' => (int) $menuItem->price_paise,
                    'qty' => $qty,
                    'notes' => $line['notes'] ?? null,
                    'guest_label' => $line['guest_label'] ?? null,
                    'line_total_paise' => $lineTotal,
                    'modifiers' => $modifierLines,
                ];
            }

            $customer = $this->resolveCustomer($restaurant, $meta, (int) ($meta['created_by'] ?? 0));

            $discount = min((int) ($meta['discount_paise'] ?? 0), $subtotal);
            $redeemPoints = (int) ($meta['redeem_points'] ?? 0);
            if ($redeemPoints > 0 && $customer) {
                $discount = min($subtotal, $discount + $this->loyalty->redeem($customer, $redeemPoints));
            }
            $taxable = $subtotal - $discount;

            $taxRate = (float) ($restaurant->setting('tax_rate') ?? 0);
            $regime = TaxCalculator::getRegimeForRestaurant($restaurant);
            $inclusive = $restaurant->tax_mode === 'inclusive';
            $break = app(TaxCalculator::class)->calculate($taxable, $taxRate, $regime, $inclusive);
            $tax = $break['total_tax'];
            $total = $inclusive ? $taxable : ($taxable + $tax);
            $total += (int) ($meta['extra_paise'] ?? 0);

            $table = null;
            if (! empty($meta['dining_table_id'])) {
                $table = DiningTable::query()
                    ->where('restaurant_id', $restaurant->id)
                    ->where('is_active', true)
                    ->firstWhere('id', (int) $meta['dining_table_id']);
            }

            $type = $meta['type'] instanceof OrderType ? $meta['type'] : OrderType::from((string) ($meta['type'] ?? 'takeaway'));

            $attributes = [
                'branch_id' => $meta['branch_id'] ?? $restaurant->defaultBranch()?->id,
                'dining_table_id' => $table?->id,
                'customer_id' => $customer?->id,
                'shift_id' => $meta['shift_id'] ?? null,
                'client_uuid' => $meta['client_uuid'] ?? null,
                'guest_id' => $meta['guest_id'] ?? null,
                'type' => $type,
                'status' => OrderStatus::Pending,
                'table_number' => $meta['table_number'] ?? $table?->name,
                'customer_name' => $meta['customer_name'] ?? $customer?->name,
                'customer_phone' => $meta['customer_phone'] ?? $customer?->phone,
                'notes' => $meta['notes'] ?? null,
                'subtotal_paise' => $subtotal,
                'discount_paise' => $discount,
                'discount_reason' => $discount > 0 ? ($meta['discount_reason'] ?? null) : null,
                'tax_paise' => $tax,
                'tax_rate' => $taxRate,
                'total_paise' => $total,
                'tax_regime' => $regime,
                'cgst_paise' => $break['cgst'],
                'sgst_paise' => $break['sgst'],
                'igst_paise' => $break['igst'],
                'vat_paise' => $break['vat'],
                'invoice_no' => 'INV-'.now()->year.'-'.str_pad((string) ($restaurant->orders()->max('id') + 1), 6, '0', STR_PAD_LEFT),
                'created_by' => $meta['created_by'] ?? null,
                'waiter_id' => $table?->waiter_id,
            ];

            if (! empty($meta['payment_method'])) {
                $attributes['payment_method'] = $meta['payment_method'];
                $attributes['payment_status'] = $meta['payment_status'] ?? 'unpaid';
                $attributes['paid_paise'] = 0;
                $attributes['due_paise'] = $total;
            }

            $order = $restaurant->orders()->create($attributes);
            $order->forceFill(['code' => '#'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)])->save();

            foreach ($prepared as $line) {
                $modifiers = $line['modifiers'];
                unset($line['modifiers']);
                $item = $order->items()->create($line);
                foreach ($modifiers as $modifier) {
                    $item->modifiers()->create($modifier);
                }
            }

            $this->inventory->deductForOrder($order);

            if ($customer) {
                $customer->increment('visits');
                $customer->increment('total_spent_paise', $total);
            }

            $initialPaid = 0;
            $paymentStatus = $meta['payment_status'] ?? null;
            if ($paymentStatus === 'paid') {
                $initialPaid = $total;
            } elseif ($paymentStatus === 'partial') {
                $candidate = (int) ($meta['paid_paise'] ?? 0);
                if ($candidate <= 0 || $candidate >= $total) {
                    throw ValidationException::withMessages([
                        'paid_paise' => __('Partial payment must be between 0 and total.'),
                    ]);
                }
                $initialPaid = $candidate;
            }

            if ($initialPaid > 0 && ! empty($meta['payment_method'])) {
                $shift = $meta['shift_id'] ?? null ? Shift::query()->find($meta['shift_id']) : null;
                $this->payments->record($order, [[
                    'method' => $meta['payment_method'],
                    'amount_paise' => $initialPaid,
                ]], $shift);
            }

            return $order->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function resolveCustomer(Restaurant $restaurant, array $meta, int $createdBy): ?Customer
    {
        $phone = trim((string) ($meta['customer_phone'] ?? ''));
        if ($phone === '') {
            return null;
        }

        return $restaurant->customers()->firstOrCreate(
            ['phone' => $phone],
            [
                'name' => $meta['customer_name'] ?? $phone,
                'created_by' => $createdBy ?: null,
            ],
        );
    }
}
