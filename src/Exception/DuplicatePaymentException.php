<?php

namespace App\Exception;

final class DuplicatePaymentException extends DomainException
{
    public function __construct(public readonly string $idempotencyKey)
    {
        parent::__construct(sprintf(
            'A payment with idempotency key "%s" has already been processed.',
            $idempotencyKey,
        ));
    }

    public function errorCode(): string
    {
        return 'DUPLICATE_PAYMENT';
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}
