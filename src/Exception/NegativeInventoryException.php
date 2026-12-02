<?php

namespace App\Exception;

final class NegativeInventoryException extends DomainException
{
    public function __construct(string $sku, int $attemptedQuantity)
    {
        parent::__construct(sprintf(
            'Operation rejected: stock for SKU "%s" would go negative (resulting quantity %d).',
            $sku,
            $attemptedQuantity,
        ));
    }

    public function errorCode(): string
    {
        return 'NEGATIVE_INVENTORY_REJECTED';
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}
