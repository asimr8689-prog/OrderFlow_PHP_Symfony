<?php

namespace App\Exception;

use App\Enum\OrderStatus;

final class InvalidOrderStateTransitionException extends DomainException
{
    public function __construct(
        public readonly OrderStatus $from,
        public readonly OrderStatus $to,
    ) {
        parent::__construct(sprintf(
            'Cannot transition order from "%s" to "%s".',
            $from->value,
            $to->value,
        ));
    }

    public function errorCode(): string
    {
        return 'INVALID_ORDER_STATE_TRANSITION';
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}
