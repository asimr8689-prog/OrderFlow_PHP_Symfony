<?php

namespace App\Tests\Unit;

use App\Service\PricingService;
use PHPUnit\Framework\TestCase;

final class PricingServiceTest extends TestCase
{
    private PricingService $pricing;

    protected function setUp(): void
    {
        $this->pricing = new PricingService();
    }

    public function testSubtotalSumsLines(): void
    {
        $lines = [['unitPrice' => 10.00, 'quantity' => 2], ['unitPrice' => 5.50, 'quantity' => 3]];
        self::assertSame(36.50, $this->pricing->calculateSubtotal($lines));
    }

    public function testTaxIsPercentOfSubtotal(): void
    {
        self::assertSame(8.50, $this->pricing->calculateTax(100.00, 8.5));
    }

    public function testDiscountCombinesPercentAndFlatButNeverExceedsSubtotal(): void
    {
        self::assertSame(100.00, $this->pricing->calculateDiscount(100.00, 50.0, 60.0));
        self::assertSame(15.00, $this->pricing->calculateDiscount(100.00, 10.0, 5.0));
    }

    public function testOrderTotalsAppliesDiscountBeforeTax(): void
    {
        $lines = [['unitPrice' => 100.00, 'quantity' => 1]];
        $totals = $this->pricing->calculateOrderTotals($lines, 10.0, 5.0, 10.0, null);
        // subtotal 100, discount 10 -> taxable 90, tax 9, total 90+9+5=104
        self::assertSame(100.0, $totals['subtotal']);
        self::assertSame(10.0, $totals['discount']);
        self::assertSame(9.0, $totals['tax']);
        self::assertSame(5.0, $totals['shipping']);
        self::assertSame(104.0, $totals['total']);
    }

    public function testOrderTotalsWithNoDiscount(): void
    {
        $lines = [['unitPrice' => 19.99, 'quantity' => 3]];
        $totals = $this->pricing->calculateOrderTotals($lines, 8.5, 7.99);
        self::assertSame(59.97, $totals['subtotal']);
        self::assertSame(0.0, $totals['discount']);
        self::assertEqualsWithDelta(5.10, $totals['tax'], 0.01);
    }
}
