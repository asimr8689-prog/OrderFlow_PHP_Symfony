<?php

namespace App\Exception;

final class UnauthorizedOrganizationAccessException extends DomainException
{
    public function __construct()
    {
        parent::__construct('You do not have access to resources outside your organization.');
    }

    public function errorCode(): string
    {
        return 'UNAUTHORIZED_ORGANIZATION_ACCESS';
    }

    public function httpStatusCode(): int
    {
        return 403;
    }
}
