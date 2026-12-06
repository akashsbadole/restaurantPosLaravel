<?php

namespace App\Services\Ordering;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Shift;
use App\Models\ShiftTransaction;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Record one or more payments against an order (supports split / mixed methods).
     * Adds to any previously paid amount and keeps order aggregates in sync.
     *
     * @param  array<int, array{method: string, amount_paise: int, reference?: string|null}>  $payments
     */
    public function record(Order $order, array $payments, ?Shift $shift = null): void
    {
        $payments = array_values(array_filter(
            $payments,
            fn (array $p) => (int) ($p['amount_paise'] ?? 0) > 0,
        ));

        if ($payments === []) {
            return;
        }

        DB::transaction(function () use ($order, $payments, $shift) {
            $added = 0;
            $lastMethod = $order->payment_method;

            foreach ($payments as $payment) {
                $amount = (int) $payment['amount_paise'];
                $method = $payment['method'];
                $added += $amount;
                $lastMethod = $method;

                OrderPayment::query()->create([
                    'order_id' => $order->id,
                    'shift_id' => $shift?->id,
                    'method' => $method,
                    'amount_paise' => $amount,
                    'reference' => $payment['reference'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                if ($shift) {
                    ShiftTransaction::query()->create([
                        'shift_id' => $shift->id,
                        'type' => ShiftTransaction::TYPE_SALE,
                        'amount_paise' => $amount,
                        'method' => $method,
                        'order_id' => $order->id,
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            $paid = (int) $order->paid_paise + $added;
            $due = max((int) $order->total_paise - $paid, 0);

            $order->update([
                'payment_method' => $lastMethod,
                'payment_status' => $due === 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
                'paid_paise' => $paid,
                'due_paise' => $due,
                'settled_at' => $due === 0 ? now() : $order->settled_at,
            ]);
        });
    }
}
