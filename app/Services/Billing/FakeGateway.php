<?php

namespace App\Services\Billing;

use App\Contracts\PaymentGateway;
use App\Models\Plan;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Local development / test gateway. Renders an in-app "simulate payment"
 * page so the full checkout → callback → activation flow can be exercised
 * without real gateway credentials.
 */
class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function createCheckout(Restaurant $restaurant, Plan $plan, string $reference): CheckoutSession
    {
        Cache::put('fake-checkout.'.$reference, [
            'restaurant_id' => $restaurant->id,
            'plan_code' => $plan->code,
            'amount' => $plan->price_paise,
        ], now()->addHour());

        return new CheckoutSession([
            'type' => 'redirect',
            'url' => route('billing.fake-pay', ['reference' => $reference]),
            'reference' => $reference,
        ]);
    }

    public function verifyCallback(Request $request): PaymentResult
    {
        $reference = (string) $request->input('reference');
        $token = (string) $request->input('token');
        $decision = (string) $request->input('decision', 'success');

        $stored = Cache::get('fake-checkout.'.$reference);

        if ($stored === null) {
            throw new PaymentVerificationException('Unknown or expired checkout reference.');
        }

        if (! hash_equals(hash('sha256', $reference), $token)) {
            throw new PaymentVerificationException('Fake checkout token mismatch.');
        }

        return new PaymentResult(
            reference: $reference,
            gatewayPaymentId: $decision === 'success' ? 'fake_'.Str::lower(Str::random(16)) : null,
            status: $decision === 'success' ? 'captured' : 'failed',
            payload: $stored,
        );
    }

    public function verifyWebhook(Request $request): VerifiedWebhook
    {
        $payload = $request->json()->all();

        return new VerifiedWebhook(
            eventId: (string) ($payload['event_id'] ?? uniqid('fake_', true)),
            eventType: (string) ($payload['event'] ?? 'fake.event'),
            payload: $payload,
        );
    }

    public function token(string $reference): string
    {
        return hash('sha256', $reference);
    }
}
