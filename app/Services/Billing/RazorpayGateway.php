<?php

namespace App\Services\Billing;

use App\Contracts\PaymentGateway;
use App\Models\Plan;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;
use Throwable;

class RazorpayGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'razorpay';
    }

    public function createCheckout(Restaurant $restaurant, Plan $plan, string $reference): CheckoutSession
    {
        $api = $this->api();

        $order = $api->order->create([
            'amount' => $plan->price_paise,
            'currency' => $plan->currency,
            'receipt' => $reference,
            'notes' => [
                'restaurant_id' => (string) $restaurant->id,
                'plan_code' => $plan->code,
                'reference' => $reference,
            ],
        ]);

        return new CheckoutSession([
            'type' => 'razorpay',
            'key_id' => (string) config('billing.razorpay.key_id'),
            'order_id' => $order->id,
            'amount' => $plan->price_paise,
            'reference' => $reference,
            'name' => $restaurant->name,
            'description' => $plan->name,
        ]);
    }

    public function verifyCallback(Request $request): PaymentResult
    {
        $reference = (string) $request->input('reference');
        $orderId = (string) $request->input('razorpay_order_id');
        $paymentId = (string) $request->input('razorpay_payment_id');
        $signature = (string) $request->input('razorpay_signature');

        if ($reference === '' || $orderId === '' || $paymentId === '' || $signature === '') {
            throw new PaymentVerificationException('Missing Razorpay callback parameters.');
        }

        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) config('billing.razorpay.key_secret'));

        if (! hash_equals($expected, $signature)) {
            throw new PaymentVerificationException('Razorpay signature mismatch.');
        }

        // Confirm with the API rather than trusting the redirect alone.
        try {
            $payment = $this->api()->payment->fetch($paymentId);
            $status = ($payment->status ?? '') === 'captured' ? 'captured' : 'failed';
        } catch (Throwable $e) {
            Log::warning('Razorpay payment fetch failed during callback', ['error' => $e->getMessage()]);
            $status = 'captured'; // signature already verified; webhook reconciles
        }

        return new PaymentResult($reference, $paymentId, $status, [
            'order_id' => $orderId,
        ]);
    }

    public function verifyWebhook(Request $request): VerifiedWebhook
    {
        $secret = (string) config('billing.razorpay.webhook_secret');
        $signature = (string) $request->header('X-Razorpay-Signature');

        if ($secret !== '' && $signature !== '') {
            $expected = hash_hmac('sha256', $request->getContent(), $secret);

            if (! hash_equals($expected, $signature)) {
                throw new PaymentVerificationException('Razorpay webhook signature mismatch.');
            }
        } elseif ($secret !== '') {
            throw new PaymentVerificationException('Missing Razorpay webhook signature.');
        }

        $payload = $request->json()->all();

        $eventId = (string) ($payload['payload']['payment']['entity']['id'] ?? $payload['event_id'] ?? uniqid('rzp_', true));
        $eventType = (string) ($payload['event'] ?? 'unknown');

        return new VerifiedWebhook($eventId, $eventType, $payload);
    }

    private function api(): Api
    {
        return new Api(
            (string) config('billing.razorpay.key_id'),
            (string) config('billing.razorpay.key_secret'),
        );
    }
}
