<?php

namespace App\Services\Billing;

readonly class PaymentResult
{
    public function __construct(
        public string $reference,
        public ?string $gatewayPaymentId,
        public string $status, // captured | failed
        public array $payload = [],
    ) {}

    public function isCaptured(): bool
    {
        return $this->status === 'captured';
    }
}
