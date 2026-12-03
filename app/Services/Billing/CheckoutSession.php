<?php

namespace App\Services\Billing;

/**
 * A checkout session handed to the frontend.
 *
 * @phpstan-type CheckoutData array{
 *     type: 'redirect'|'razorpay'|'paytm'|'fake',
 *     url?: string,
 *     key_id?: string,
 *     order_id?: string,
 *     txn_token?: string,
 *     amount?: int,
 *     reference?: string
 * }
 */
readonly class CheckoutSession
{
    /**
     * @param  CheckoutData  $data
     */
    public function __construct(public array $data) {}

    public function type(): string
    {
        return $this->data['type'];
    }
}
