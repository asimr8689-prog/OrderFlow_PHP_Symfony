<?php

namespace App\Exception;

final class ValidationFailedException extends DomainException
{
    /**
     * @param array<string, string[]> $errors field => list of messages
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Validation failed.');
    }

    public function errorCode(): string
    {
        return 'VALIDATION_FAILED';
    }

    public function httpStatusCode(): int
    {
        return 422;
    }
}
