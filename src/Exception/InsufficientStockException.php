<?php

namespace App\Exception;

final class InsufficientStockException extends DomainException
{
    public function __construct(
        public readonly string $sku,
        public readonly int $requested,
        public readonly int $available,
    ) {
        parent::__construct(sprintf(
            'Insufficient stock for SKU "%s": requested %d, available %d.',
            $sku,
            $requested,
            $available,
        ));
    }

    public function errorCode(): string
    {
        return 'INSUFFICIENT_STOCK';
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}
