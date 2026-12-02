<?php

namespace App\Tests\Unit;

use App\Entity\InventoryItem;
use App\Entity\Organization;
use App\Entity\Product;
use App\Entity\ProductVariant;
use App\Entity\Warehouse;
use App\Exception\InsufficientStockException;
use App\Exception\NegativeInventoryException;
use App\Service\InventoryMathService;
use PHPUnit\Framework\TestCase;

final class InventoryMathServiceTest extends TestCase
{
    private InventoryMathService $math;

    protected function setUp(): void
    {
        $this->math = new InventoryMathService();
    }

    private function makeItem(int $onHand, int $reserved = 0): InventoryItem
    {
        $org = new Organization('Test Org', 'test-org');
        $product = new Product($org, 'Widget');
        $variant = new ProductVariant($product, 'WID-00001', 'Default', '9.99');
        $warehouse = new Warehouse($org, 'WH1', 'Warehouse One');
        $item = new InventoryItem($variant, $warehouse);
        $item->setQuantityOnHand($onHand);
        $item->setQuantityReserved($reserved);

        return $item;
    }

    public function testReserveReducesAvailableQuantity(): void
    {
        $item = $this->makeItem(100, 0);
        $this->math->reserve($item, 30);
        self::assertSame(30, $item->getQuantityReserved());
        self::assertSame(70, $item->getAvailableQuantity());
        self::assertSame(100, $item->getQuantityOnHand());
    }

    public function testReservingMoreThanAvailableThrows(): void
    {
        $item = $this->makeItem(10, 5); // 5 available
        $this->expectException(InsufficientStockException::class);
        $this->math->reserve($item, 6);
    }

    public function testReserveExactlyAvailableSucceeds(): void
    {
        $item = $this->makeItem(10, 0);
        $this->math->reserve($item, 10);
        self::assertSame(0, $item->getAvailableQuantity());
    }

    public function testReleaseReservationRestoresAvailability(): void
    {
        $item = $this->makeItem(100, 30);
        $this->math->releaseReservation($item, 30);
        self::assertSame(0, $item->getQuantityReserved());
        self::assertSame(100, $item->getAvailableQuantity());
    }

    public function testReleasingMoreThanReservedThrows(): void
    {
        $item = $this->makeItem(100, 10);
        $this->expectException(\LogicException::class);
        $this->math->releaseReservation($item, 11);
    }

    public function testFulfillReservationDeductsFromOnHandAndReserved(): void
    {
        $item = $this->makeItem(100, 30);
        $this->math->fulfillReservation($item, 30);
        self::assertSame(70, $item->getQuantityOnHand());
        self::assertSame(0, $item->getQuantityReserved());
    }

    public function testFulfillingMoreThanReservedThrows(): void
    {
        $item = $this->makeItem(100, 10);
        $this->expectException(\LogicException::class);
        $this->math->fulfillReservation($item, 11);
    }

    public function testReceiveStockIncreasesOnHand(): void
    {
        $item = $this->makeItem(50, 0);
        $this->math->receiveStock($item, 25);
        self::assertSame(75, $item->getQuantityOnHand());
    }

    public function testNegativeAdjustmentBelowReservedIsRejected(): void
    {
        $item = $this->makeItem(20, 15);
        $this->expectException(\LogicException::class);
        $this->math->adjustStock($item, -10); // would leave 10 on hand but 15 reserved
    }

    public function testAdjustmentBelowZeroThrowsNegativeInventoryException(): void
    {
        $item = $this->makeItem(5, 0);
        $this->expectException(NegativeInventoryException::class);
        $this->math->adjustStock($item, -10);
    }

    public function testPositiveAdjustmentIncreasesOnHand(): void
    {
        $item = $this->makeItem(5, 0);
        $this->math->adjustStock($item, 10);
        self::assertSame(15, $item->getQuantityOnHand());
    }

    public function testZeroQuantityOperationsAreRejected(): void
    {
        $item = $this->makeItem(10, 0);
        $this->expectException(\InvalidArgumentException::class);
        $this->math->reserve($item, 0);
    }

    public function testNegativeQuantityOperationsAreRejected(): void
    {
        $item = $this->makeItem(10, 0);
        $this->expectException(\InvalidArgumentException::class);
        $this->math->receiveStock($item, -5);
    }

    public function testRemoveForTransferRespectsAvailableStock(): void
    {
        $item = $this->makeItem(50, 20); // 30 available
        $this->math->removeForTransfer($item, 30);
        self::assertSame(20, $item->getQuantityOnHand());
    }

    public function testRemoveForTransferBeyondAvailableThrows(): void
    {
        $item = $this->makeItem(50, 20); // 30 available
        $this->expectException(InsufficientStockException::class);
        $this->math->removeForTransfer($item, 31);
    }

    public function testRestockReturnIncreasesOnHand(): void
    {
        $item = $this->makeItem(10, 0);
        $this->math->restockReturn($item, 5);
        self::assertSame(15, $item->getQuantityOnHand());
    }

    public function testNeverGoesNegativeAcrossRepeatedReservations(): void
    {
        $item = $this->makeItem(10, 0);
        $this->math->reserve($item, 4);
        $this->math->reserve($item, 4);
        self::assertSame(2, $item->getAvailableQuantity());
        $this->expectException(InsufficientStockException::class);
        $this->math->reserve($item, 3); // only 2 left
    }
}
