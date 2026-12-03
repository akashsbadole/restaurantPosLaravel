<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\WebhookEvent;
use App\Services\Billing\BillingService;
use App\Services\Billing\FakeGateway;
use App\Services\Billing\PaymentVerificationException;
use App\Services\Billing\PaytmGateway;
use App\Services\Billing\RazorpayGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class WebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, BillingService $billing): Response
    {
        $handler = match ($gateway) {
            'razorpay' => app(RazorpayGateway::class),
            'paytm' => app(PaytmGateway::class),
            'fake' => app(FakeGateway::class),
            default => null,
        };

        if ($handler === null) {
            return response('Unknown gateway', 404);
        }

        try {
            $event = $handler->verifyWebhook($request);
        } catch (PaymentVerificationException $e) {
            Log::warning('Webhook rejected', ['gateway' => $gateway, 'reason' => $e->getMessage()]);

            return response('Invalid signature', 400);
        }

        $record = WebhookEvent::firstOrCreate(
            ['gateway' => $gateway, 'event_id' => $event->eventId],
            ['event_type' => $event->eventType, 'payload' => $event->payload],
        );

        if ($record->processed_at !== null) {
            return response('Duplicate ignored', 200);
        }

        $this->process($gateway, $event->eventType, $event->payload, $billing);

        $record->forceFill(['processed_at' => now()])->save();

        return response('OK', 200);
    }

    private function process(string $gateway, string $eventType, array $payload, BillingService $billing): void
    {
        if ($gateway === 'razorpay') {
            $entity = $payload['payload']['payment']['entity'] ?? null;

            if ($entity === null) {
                return;
            }

            $reference = (string) ($entity['notes']['reference'] ?? '');

            if ($reference === '') {
                return;
            }

            $payment = Payment::where('reference', $reference)->first();

            if ($payment === null || $payment->status === Payment::STATUS_CAPTURED) {
                return;
            }

            if ($eventType === 'payment.captured') {
                $billing->capturePayment($payment, (string) ($entity['id'] ?? null), ['webhook' => $entity]);
            } elseif ($eventType === 'payment.failed') {
                $billing->failPayment($payment, ['webhook' => $entity]);
            }

            return;
        }

        if ($gateway === 'paytm') {
            $reference = (string) ($payload['ORDERID'] ?? '');

            if ($reference === '') {
                return;
            }

            $payment = Payment::where('reference', $reference)->first();

            if ($payment === null || $payment->status === Payment::STATUS_CAPTURED) {
                return;
            }

            if (($payload['STATUS'] ?? '') === 'TXN_SUCCESS') {
                $billing->capturePayment($payment, (string) ($payload['TXNID'] ?? null), ['webhook' => $payload]);
            } else {
                $billing->failPayment($payment, ['webhook' => $payload]);
            }
        }
    }
}
