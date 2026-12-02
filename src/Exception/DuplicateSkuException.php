<?php

namespace App\Exception;

final class DuplicateSkuException extends DomainException
{
    public function __construct(public readonly string $sku)
    {
        parent::__construct(sprintf('SKU "%s" already exists.', $sku));
    }

    public function errorCode(): string
    {
        return 'DUPLICATE_SKU';
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}
