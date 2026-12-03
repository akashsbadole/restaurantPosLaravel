<?php

namespace App\Services\Billing;

readonly class VerifiedWebhook
{
    public function __construct(
        public string $eventId,
        public string $eventType,
        public array $payload = [],
    ) {}
}
