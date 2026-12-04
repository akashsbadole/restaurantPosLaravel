<?php

namespace App\Http\Controllers\Billing;

use App\Contracts\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\Billing\BillingService;
use App\Services\Billing\FakeGateway;
use App\Services\Billing\PaymentVerificationException;
use App\Services\Billing\PaytmGateway;
use App\Services\Billing\RazorpayGateway;
use App\Support\CurrentRestaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    /**
     * Start checkout for a paid plan.
     */
    public function store(Request $request, PaymentGateway $gateway): RedirectResponse|View
    {
        $plan = Plan::active()->findOrFail($request->integer('plan_id'));
        $restaurant = $this->current->restaurant();

        if ($plan->price_paise === 0) {
            return redirect()->route('billing.plans')->with('status', __('This plan does not require payment.'));
        }

        $reference = 'pay_'.Str::lower(Str::random(24));

        $payment = Payment::create([
            'restaurant_id' => $restaurant->id,
            'plan_id' => $plan->id,
            'reference' => $reference,
            'amount_paise' => $plan->price_paise,
            'currency' => $plan->currency,
            'gateway' => $gateway->name(),
            'status' => Payment::STATUS_PENDING,
        ]);

        try {
            $session = $gateway->createCheckout($restaurant, $plan, $reference);
        } catch (Throwable $e) {
            $payment->forceFill([
                'status' => Payment::STATUS_FAILED,
                'payload' => ['error' => $e->getMessage()],
            ])->save();

            if (config('app.debug')) {
                throw $e;
            }

            return redirect()->route('billing.plans')
                ->with('error', __('Could not start checkout. Please try again.'));
        }

        $payment->forceFill(['payload' => array_merge($payment->payload ?? [], ['checkout' => $session->data])])->save();

        if ($session->type() === 'redirect') {
            return redirect()->to($session->data['url']);
        }

        return view('billing.checkout', [
            'plan' => $plan,
            'session' => $session,
            'reference' => $reference,
            'gateway' => $gateway->name(),
        ]);
    }

    /**
     * On-site callback return (Razorpay / Paytm / fake).
     */
    public function callback(Request $request, BillingService $billing): RedirectResponse
    {
        $gateway = $this->resolveGateway($request);

        try {
            $result = $gateway->verifyCallback($request);
        } catch (PaymentVerificationException $e) {
            return redirect()->route('billing.plans')
                ->with('error', __('Payment verification failed: :reason', ['reason' => $e->getMessage()]));
        }

        $payment = Payment::where('reference', $result->reference)->first();

        if ($payment === null) {
            return redirect()->route('billing.plans')
                ->with('error', __('Payment reference not found.'));
        }

        if ($result->isCaptured() && $payment->status !== Payment::STATUS_CAPTURED) {
            $billing->capturePayment($payment, $result->gatewayPaymentId, $result->payload);

            return redirect()->route('billing.result', ['reference' => $payment->reference, 'status' => 'success']);
        }

        if (! $result->isCaptured()) {
            $billing->failPayment($payment, $result->payload);
        }

        return redirect()->route('billing.result', ['reference' => $payment->reference, 'status' => 'failed']);
    }

    /**
     * Local simulate-payment page (fake gateway only).
     */
    public function fakePay(string $reference): View|RedirectResponse
    {
        if (config('billing.gateway') !== 'fake') {
            return redirect()->route('billing.plans');
        }

        $payment = Payment::where('reference', $reference)->first();

        if ($payment === null) {
            return redirect()->route('billing.plans')->with('error', __('Unknown checkout reference.'));
        }

        return view('billing.fake-pay', [
            'payment' => $payment,
            'plan' => $payment->plan,
            'token' => hash('sha256', $reference),
        ]);
    }

    public function result(string $reference): View|RedirectResponse
    {
        $payment = Payment::where('reference', $reference)->first();

        if ($payment === null) {
            return redirect()->route('billing.plans');
        }

        return view('billing.result', [
            'payment' => $payment,
            'plan' => $payment->plan,
            'success' => $payment->status === Payment::STATUS_CAPTURED,
        ]);
    }

    private function resolveGateway(Request $request): PaymentGateway
    {
        $name = (string) config('billing.gateway');

        if ($request->filled('gateway')) {
            $name = (string) $request->input('gateway');
        }

        return match ($name) {
            'paytm' => app(PaytmGateway::class),
            'fake' => app(FakeGateway::class),
            default => app(RazorpayGateway::class),
        };
    }
}
