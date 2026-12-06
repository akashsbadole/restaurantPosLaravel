<?php

namespace App\Services\Ordering;

use App\Models\Customer;
use App\Models\LoyaltyTransaction;
use App\Models\Order;

class LoyaltyService
{
    /**
     * Award loyalty points for a completed order (idempotent per order).
     */
    public function award(Order $order): void
    {
        $customer = $order->customer;
        if (! $customer) {
            return;
        }

        $exists = LoyaltyTransaction::query()
            ->where('customer_id', $customer->id)
            ->where('order_id', $order->id)
            ->where('type', 'earn')
            ->exists();

        if ($exists) {
            return;
        }

        $rate = (int) ($order->restaurant->setting('loyalty_points_per_100_paise') ?? 1);
        $points = (int) floor(((int) $order->total_paise) / 10000) * max(1, $rate);

        if ($points <= 0) {
            return;
        }

        LoyaltyTransaction::query()->create([
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'points' => $points,
            'type' => 'earn',
            'note' => 'Order '.$order->code,
        ]);

        $customer->increment('loyalty_points', $points);
    }

    /**
     * Redeem points at POS. Returns the paise discount to apply (0 if not enough points).
     */
    public function redeem(Customer $customer, int $points): int
    {
        if ($points <= 0 || $customer->loyalty_points < $points) {
            return 0;
        }

        $rate = (int) ($customer->restaurant->setting('loyalty_redeem_rate_paise') ?? 10);
        $paise = $points * max(1, $rate);

        LoyaltyTransaction::query()->create([
            'customer_id' => $customer->id,
            'points' => $points,
            'type' => 'redeem',
            'note' => 'POS redemption',
        ]);

        $customer->decrement('loyalty_points', $points);

        return $paise;
    }
}
