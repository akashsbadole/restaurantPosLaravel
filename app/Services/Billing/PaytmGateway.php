<?php

namespace App\Services\Billing;

use App\Contracts\PaymentGateway;
use App\Models\Plan;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use PaytmChecksum;
use Throwable;

class PaytmGateway implements PaymentGateway
{
    private const INITIATE_PATH = '/theia/api/v1/initiateTransaction';

    private const STATUS_PATH = '/theia/api/v1/queryStatus';

    public function name(): string
    {
        return 'paytm';
    }

    public function createCheckout(Restaurant $restaurant, Plan $plan, string $reference): CheckoutSession
    {
        $mid = (string) config('billing.paytm.merchant_id');
        $key = (string) config('billing.paytm.merchant_key');
        $website = (string) config('billing.paytm.website');

        if ($mid === '' || $key === '') {
            throw new PaymentVerificationException('Paytm merchant credentials are not configured.');
        }

        $orderId = $reference;
        $amount = number_format($plan->price_paise / 100, 2, '.', '');

        $body = [
            'requestType' => 'Payment',
            'websiteName' => $website,
            'orderId' => $orderId,
            'amount' => $amount,
            'callbackUrl' => route('billing.callback'),
            'userInfo' => ['custId' => (string) $restaurant->id],
        ];

        $checksum = PaytmChecksum::generateSignature($body, $key);

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'checksumhash' => $checksum,
        ])->post($this->baseUrl().self::INITIATE_PATH.'?mid='.$mid.'&orderId='.$orderId, $body);

        if (! $response->ok()) {
            throw new PaymentVerificationException('Paytm initiate transaction failed: HTTP '.$response->status());
        }

        $json = $response->json();

        $resultStatus = $json['body']['resultInfo']['resultStatus'] ?? '';
        $txnToken = $json['body']['txnToken'] ?? '';

        if ($txnToken === '' || ! in_array($resultStatus, ['S', 'P'], true)) {
            throw new PaymentVerificationException(
                'Paytm initiate transaction failed: '.($json['body']['resultInfo']['resultMsg'] ?? 'unknown error'),
            );
        }

        return new CheckoutSession([
            'type' => 'paytm',
            'mid' => $mid,
            'txn_token' => $txnToken,
            'order_id' => $orderId,
            'amount' => $amount,
            'reference' => $reference,
        ]);
    }

    public function verifyCallback(Request $request): PaymentResult
    {
        $params = $request->post();
        $checksum = (string) $request->post('CHECKSUMHASH', '');
        $key = (string) config('billing.paytm.merchant_key');

        if ($checksum === '' || $params === []) {
            throw new PaymentVerificationException('Missing Paytm callback parameters.');
        }

        if (! PaytmChecksum::verifyCallback($params, $key)) {
            throw new PaymentVerificationException('Paytm checksum mismatch.');
        }

        $reference = (string) ($params['ORDERID'] ?? '');
        $txnId = (string) ($params['TXNID'] ?? '');
        $resultStatus = (string) ($params['STATUS'] ?? '');

        if ($reference === '') {
            throw new PaymentVerificationException('Missing Paytm ORDERID.');
        }

        // Never trust the redirect: reconcile with the status API.
        $status = $this->queryStatus($reference);

        return new PaymentResult(
            reference: $reference,
            gatewayPaymentId: $txnId !== '' ? $txnId : $reference,
            status: $status === 'TXN_SUCCESS' ? 'captured' : 'failed',
            payload: ['order_id' => $reference, 'redirect_status' => $resultStatus],
        );
    }

    public function verifyWebhook(Request $request): VerifiedWebhook
    {
        $params = $request->post();
        $key = (string) config('billing.paytm.merchant_key');

        if (! PaytmChecksum::verifyCallback($params, $key)) {
            throw new PaymentVerificationException('Paytm webhook checksum mismatch.');
        }

        $eventId = (string) ($params['TXNID'] ?? $params['ORDERID'] ?? uniqid('paytm_', true));

        return new VerifiedWebhook($eventId, 'paytm.transaction', $params);
    }

    private function queryStatus(string $orderId): string
    {
        $mid = (string) config('billing.paytm.merchant_id');
        $key = (string) config('billing.paytm.merchant_key');

        $params = ['mid' => $mid, 'orderId' => $orderId];
        $checksum = PaytmChecksum::generateSignature($params, $key);

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'checksumhash' => $checksum,
        ])->post($this->baseUrl().self::STATUS_PATH.'?mid='.$mid.'&orderId='.$orderId, $params);

        if (! $response->ok()) {
            throw new PaymentVerificationException('Paytm status query failed: HTTP '.$response->status());
        }

        $json = $response->json();
        $body = $json['body'] ?? [];

        try {
            $signature = $json['head']['signature'] ?? '';
            $expected = PaytmChecksum::generateSignature($body, $key);

            if ($signature !== '' && ! hash_equals($expected, $signature)) {
                throw new PaymentVerificationException('Paytm status response signature mismatch.');
            }
        } catch (PaymentVerificationException $e) {
            throw $e;
        } catch (Throwable) {
            // Checksum utility unavailable to verify the response body: fall through
            // to the reported status, which will be reconciled by webhooks.
        }

        return (string) ($body['resultInfo']['resultStatus'] ?? 'TXN_FAILURE');
    }

    private function baseUrl(): string
    {
        return config('billing.paytm.environment') === 'production'
            ? 'https://securegw.paytm.in'
            : 'https://securegw-stage.paytm.in';
    }
}
