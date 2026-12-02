<?php

namespace App\Tests\Unit;

use App\Entity\Order;
use App\Entity\Organization;
use App\Entity\Payment;
use App\Entity\Refund;
use App\Exception\DuplicatePaymentException;
use App\Exception\RefundExceedsPaymentException;
use App\Service\PaymentMathService;
use PHPUnit\Framework\TestCase;

final class PaymentMathServiceTest extends TestCase
{
    private PaymentMathService $math;

    protected function setUp(): void
    {
        $this->math = new PaymentMathService();
    }

    private function makeOrder(): Order
    {
        $org = new Organization('Test Org', 'test-org-pay');

        return new Order($org, 'ORD-20261201-000001', 'customer@example.com');
    }

    public function testNoExistingPaymentPassesDuplicateCheck(): void
    {
        $this->math->assertNotDuplicate(null);
        $this->addToAssertionCount(1);
    }

    public function testExistingPaymentForKeyThrows(): void
    {
        $payment = new Payment($this->makeOrder(), 'key-123', 'simulated', '50.00');
        $this->expectException(DuplicatePaymentException::class);
        $this->math->assertNotDuplicate($payment);
    }

    public function testFullRefundOfUnrefundedPaymentIsAllowed(): void
    {
        $payment = new Payment($this->makeOrder(), 'key-456', 'simulated', '100.00');
        $this->math->assertRefundAllowed($payment, 100.00);
        $this->addToAssertionCount(1);
    }

    public function testPartialRefundThenSecondPartialWithinRemainingIsAllowed(): void
    {
        $payment = new Payment($this->makeOrder(), 'key-789', 'simulated', '100.00');
        new Refund($payment, '40.00');
        self::assertSame(60.0, $payment->getRemainingRefundable());
        $this->math->assertRefundAllowed($payment, 60.00);
        $this->addToAssertionCount(1);
    }

    public function testRefundExceedingRemainingThrows(): void
    {
        $payment = new Payment($this->makeOrder(), 'key-999', 'simulated', '100.00');
        new Refund($payment, '80.00');
        $this->expectException(RefundExceedsPaymentException::class);
        $this->math->assertRefundAllowed($payment, 30.00); // only 20 remaining
    }

    public function testZeroOrNegativeRefundAmountRejected(): void
    {
        $payment = new Payment($this->makeOrder(), 'key-000', 'simulated', '100.00');
        $this->expectException(\InvalidArgumentException::class);
        $this->math->assertRefundAllowed($payment, 0);
    }

    public function testPaymentStatusBecomesRefundedWhenFullyRefunded(): void
    {
        $payment = new Payment($this->makeOrder(), 'key-full', 'simulated', '50.00');
        new Refund($payment, '50.00');
        self::assertSame(\App\Enum\PaymentStatus::REFUNDED, $payment->getStatus());
    }

    public function testPaymentStatusBecomesPartiallyRefunded(): void
    {
        $payment = new Payment($this->makeOrder(), 'key-partial', 'simulated', '50.00');
        new Refund($payment, '20.00');
        self::assertSame(\App\Enum\PaymentStatus::PARTIALLY_REFUNDED, $payment->getStatus());
    }
}
