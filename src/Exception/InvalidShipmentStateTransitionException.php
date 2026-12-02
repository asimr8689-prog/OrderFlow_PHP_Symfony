<?php

namespace App\Exception;

use App\Enum\ShipmentStatus;

final class InvalidShipmentStateTransitionException extends DomainException
{
    public function __construct(public readonly ShipmentStatus $from, public readonly ShipmentStatus $to)
    {
        parent::__construct(sprintf('Cannot transition shipment from "%s" to "%s".', $from->value, $to->value));
    }

    public function errorCode(): string
    {
        return 'INVALID_SHIPMENT_STATE_TRANSITION';
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}
