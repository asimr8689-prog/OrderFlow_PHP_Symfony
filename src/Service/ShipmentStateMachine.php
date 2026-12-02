<?php

namespace App\Service;

use App\Enum\ShipmentStatus;
use App\Exception\InvalidShipmentStateTransitionException;

class ShipmentStateMachine
{
    public function assertCanTransition(ShipmentStatus $from, ShipmentStatus $to): void
    {
        if ($from === $to || !in_array($to, $from->allowedTransitions(), true)) {
            throw new InvalidShipmentStateTransitionException($from, $to);
        }
    }
}
