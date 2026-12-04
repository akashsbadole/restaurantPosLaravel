<?php

namespace App\Services\Billing;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class BillingService
{
    /**
     * Mark a payment captured and activate/extend the restaurant's subscription.
     * Safe to call repeatedly (webhook + callback may both fire).
     */
    public function capturePayment(Payment $payment, ?string $gatewayPaymentId = null, array $payload = []): Subscription
    {
        return DB::transaction(function () use ($payment, $gatewayPaymentId, $payload) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== Payment::STATUS_CAPTURED) {
                $payment->forceFill([
                    'status' => Payment::STATUS_CAPTURED,
                    'gateway_payment_id' => $gatewayPaymentId ?? $payment->gateway_payment_id,
                    'payload' => array_merge($payment->payload ?? [], $payload),
                    'paid_at' => now(),
                ])->save();
            }

            return $this->activate($payment);
        });
    }

    public function failPayment(Payment $payment, array $payload = []): void
    {
        $payment->forceFill([
            'status' => Payment::STATUS_FAILED,
            'payload' => array_merge($payment->payload ?? [], $payload),
        ])->save();
    }

    /**
     * Create or replace the restaurant's subscription from a captured payment.
     */
    private function activate(Payment $payment): Subscription
    {
        $restaurant = $payment->restaurant;
        $plan = $payment->plan;

        abort_unless($restaurant !== null && $plan !== null, 422, 'Payment is missing restaurant or plan.');

        $periodEnd = $plan->interval === 'yearly'
            ? now()->addYear()
            : now()->addMonth();

        $subscription = $restaurant->subscriptions()->lockForUpdate()->latest('id')->first();

        if ($subscription === null) {
            $subscription = new Subscription(['restaurant_id' => $restaurant->id]);
        }

        $subscription->forceFill([
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_ACTIVE,
            'gateway' => $payment->gateway,
            'gateway_subscription_id' => $payment->gateway_payment_id ?? $payment->reference,
            'trial_ends_at' => null,
            'current_period_ends_at' => $periodEnd,
            'canceled_at' => null,
        ])->save();

        $payment->forceFill(['subscription_id' => $subscription->id])->save();

        return $subscription;
    }

    /**
     * Start the free 14-day trial on the Business plan at registration.
     */
    public function startTrial(Restaurant $restaurant, int $days = 14): Subscription
    {
        $plan = Plan::where('code', Plan::SINGLE)->first()
            ?? Plan::active()->where('price_paise', '>', 0)->orderBy('sort_order')->first()
            ?? Plan::where('code', Plan::BUSINESS)->first()
            ?? Plan::where('code', Plan::PRO)->first()
            ?? Plan::where('code', Plan::FREE)->firstOrFail();

        $existing = $restaurant->subscriptions()->latest('id')->first();
        if ($existing && $existing->isUsable()) {
            return $existing;
        }

        return $restaurant->subscriptions()->create([
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_TRIALING,
            'trial_ends_at' => now()->addDays(max(1, $days)),
            'current_period_ends_at' => now()->addDays(max(1, $days)),
        ]);
    }

    /**
     * Mark subscription expired when a trial or paid period ends.
     */
    public function expireCurrentSubscription(Restaurant $restaurant): void
    {
        $restaurant->subscriptions()->latest('id')->first()?->forceFill([
            'status' => Subscription::STATUS_EXPIRED,
            'gateway' => null,
            'gateway_subscription_id' => null,
            'current_period_ends_at' => null,
        ])->save();
    }

    public function downgradeToFree(Restaurant $restaurant): void
    {
        $this->expireCurrentSubscription($restaurant);
    }

    /**
     * The plan used for limit enforcement: the active/trialing subscription's plan,
     * otherwise Free.
     */
    public function effectivePlan(Restaurant $restaurant): Plan
    {
        $subscription = $restaurant->subscriptions()->with('plan')->latest('id')->first();

        if ($subscription !== null && $subscription->isUsable() && $subscription->plan !== null) {
            return $subscription->plan;
        }

        return Plan::where('code', Plan::SINGLE)->first()
            ?? Plan::active()->orderBy('sort_order')->firstOrFail();
    }
}
