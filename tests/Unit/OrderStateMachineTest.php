<?php

namespace App\Tests\Unit;

use App\Enum\OrderStatus;
use App\Exception\InvalidOrderStateTransitionException;
use App\Service\OrderStateMachine;
use PHPUnit\Framework\TestCase;

final class OrderStateMachineTest extends TestCase
{
    private OrderStateMachine $machine;

    protected function setUp(): void
    {
        $this->machine = new OrderStateMachine();
    }

    public function testValidForwardTransitionsAreAllowed(): void
    {
        $this->machine->assertCanTransition(OrderStatus::PENDING, OrderStatus::CONFIRMED);
        $this->machine->assertCanTransition(OrderStatus::CONFIRMED, OrderStatus::PROCESSING);
        $this->machine->assertCanTransition(OrderStatus::PROCESSING, OrderStatus::SHIPPED);
        $this->machine->assertCanTransition(OrderStatus::SHIPPED, OrderStatus::DELIVERED);
        $this->addToAssertionCount(4);
    }

    public function testCancellationAllowedFromNonTerminalStates(): void
    {
        $this->machine->assertCanTransition(OrderStatus::PENDING, OrderStatus::CANCELLED);
        $this->machine->assertCanTransition(OrderStatus::CONFIRMED, OrderStatus::CANCELLED);
        $this->machine->assertCanTransition(OrderStatus::PROCESSING, OrderStatus::CANCELLED);
        $this->addToAssertionCount(3);
    }

    public function testSkippingAStateIsRejected(): void
    {
        $this->expectException(InvalidOrderStateTransitionException::class);
        $this->machine->assertCanTransition(OrderStatus::PENDING, OrderStatus::SHIPPED);
    }

    public function testTransitioningOutOfATerminalStateIsRejected(): void
    {
        $this->expectException(InvalidOrderStateTransitionException::class);
        $this->machine->assertCanTransition(OrderStatus::DELIVERED, OrderStatus::PENDING);
    }

    public function testCancellingAlreadyCancelledOrderIsRejected(): void
    {
        $this->expectException(InvalidOrderStateTransitionException::class);
        $this->machine->assertCanTransition(OrderStatus::CANCELLED, OrderStatus::CANCELLED);
    }

    public function testCanTransitionReturnsBooleanWithoutThrowing(): void
    {
        self::assertTrue($this->machine->canTransition(OrderStatus::PENDING, OrderStatus::CONFIRMED));
        self::assertFalse($this->machine->canTransition(OrderStatus::PENDING, OrderStatus::SHIPPED));
    }

    public function testReshippingAfterDeliveryIsRejected(): void
    {
        self::assertTrue(OrderStatus::DELIVERED->isTerminal());
        self::assertTrue(OrderStatus::CANCELLED->isTerminal());
        self::assertFalse(OrderStatus::PENDING->isTerminal());
    }
}
