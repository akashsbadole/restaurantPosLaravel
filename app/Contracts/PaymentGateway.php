<?php

namespace App\Contracts;

use App\Models\Plan;
use App\Models\Restaurant;
use App\Services\Billing\CheckoutSession;
use App\Services\Billing\PaymentResult;
use App\Services\Billing\PaymentVerificationException;
use App\Services\Billing\VerifiedWebhook;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    /**
     * Create a hosted checkout session for the given plan.
     */
    public function createCheckout(Restaurant $restaurant, Plan $plan, string $reference): CheckoutSession;

    /**
     * Verify an on-site callback (redirect return) and normalise the payment result.
     *
     * @throws PaymentVerificationException
     */
    public function verifyCallback(Request $request): PaymentResult;

    /**
     * Verify an inbound webhook and normalise it.
     *
     * @throws PaymentVerificationException
     */
    public function verifyWebhook(Request $request): VerifiedWebhook;
}
