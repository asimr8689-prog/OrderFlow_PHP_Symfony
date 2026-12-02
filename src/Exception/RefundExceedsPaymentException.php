<?php

namespace App\Exception;

final class RefundExceedsPaymentException extends DomainException
{
    public function __construct(public readonly float $requested, public readonly float $remaining)
    {
        parent::__construct(sprintf(
            'Refund amount %.2f exceeds remaining refundable amount %.2f.',
            $requested,
            $remaining,
        ));
    }

    public function errorCode(): string
    {
        return 'REFUND_EXCEEDS_PAYMENT';
    }

    public function httpStatusCode(): int
    {
        return 422;
    }
}
