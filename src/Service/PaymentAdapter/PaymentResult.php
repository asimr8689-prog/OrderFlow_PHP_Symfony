<?php

namespace App\Service\PaymentAdapter;

final class PaymentResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly string $providerReference,
        public readonly ?string $failureReason = null,
    ) {
    }
}
