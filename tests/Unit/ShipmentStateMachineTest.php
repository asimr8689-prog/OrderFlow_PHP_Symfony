<?php

namespace App\Tests\Unit;

use App\Enum\ShipmentStatus;
use App\Exception\InvalidShipmentStateTransitionException;
use App\Service\ShipmentStateMachine;
use PHPUnit\Framework\TestCase;

final class ShipmentStateMachineTest extends TestCase
{
    private ShipmentStateMachine $machine;

    protected function setUp(): void
    {
        $this->machine = new ShipmentStateMachine();
    }

    public function testFullHappyPathProgression(): void
    {
        $this->machine->assertCanTransition(ShipmentStatus::PENDING, ShipmentStatus::LABEL_CREATED);
        $this->machine->assertCanTransition(ShipmentStatus::LABEL_CREATED, ShipmentStatus::IN_TRANSIT);
        $this->machine->assertCanTransition(ShipmentStatus::IN_TRANSIT, ShipmentStatus::OUT_FOR_DELIVERY);
        $this->machine->assertCanTransition(ShipmentStatus::OUT_FOR_DELIVERY, ShipmentStatus::DELIVERED);
        $this->addToAssertionCount(4);
    }

    public function testSkippingStatesIsRejected(): void
    {
        $this->expectException(InvalidShipmentStateTransitionException::class);
        $this->machine->assertCanTransition(ShipmentStatus::PENDING, ShipmentStatus::DELIVERED);
    }

    public function testFailureReachableFromAnyNonTerminalState(): void
    {
        $this->machine->assertCanTransition(ShipmentStatus::IN_TRANSIT, ShipmentStatus::FAILED);
        $this->addToAssertionCount(1);
    }

    public function testTransitioningFromDeliveredIsRejected(): void
    {
        $this->expectException(InvalidShipmentStateTransitionException::class);
        $this->machine->assertCanTransition(ShipmentStatus::DELIVERED, ShipmentStatus::IN_TRANSIT);
    }
}
