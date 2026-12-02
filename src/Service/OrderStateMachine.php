<?php

namespace App\Service;

use App\Enum\OrderStatus;
use App\Exception\InvalidOrderStateTransitionException;

/**
 * Pure state-machine guard for Order status transitions. Delegates the
 * actual transition table to OrderStatus::allowedTransitions() so there is
 * a single source of truth, but is the enforcement point every write path
 * must call through.
 */
class OrderStateMachine
{
    public function assertCanTransition(OrderStatus $from, OrderStatus $to): void
    {
        if ($from === $to) {
            throw new InvalidOrderStateTransitionException($from, $to);
        }
        if (!$from->canTransitionTo($to)) {
            throw new InvalidOrderStateTransitionException($from, $to);
        }
    }

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        try {
            $this->assertCanTransition($from, $to);

            return true;
        } catch (InvalidOrderStateTransitionException) {
            return false;
        }
    }
}
