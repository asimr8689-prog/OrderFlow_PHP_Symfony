<?php

namespace App\Service;

use App\Entity\InventoryItem;
use App\Exception\InsufficientStockException;
use App\Exception\NegativeInventoryException;

/**
 * Pure stock-math operations against an InventoryItem entity. These methods
 * take no EntityManager and perform no I/O, so they are directly unit
 * testable against real InventoryItem/ProductVariant/Warehouse objects
 * (which themselves have no runtime dependency on Doctrine being booted -
 * the attributes are inert metadata until reflected upon by the ORM).
 *
 * Invariant enforced everywhere in this class: available quantity
 * (onHand - reserved) must never go negative, and onHand itself must never
 * go negative.
 */
class InventoryMathService
{
    public function reserve(InventoryItem $item, int $quantity): void
    {
        $this->assertPositive($quantity);
        $available = $item->getAvailableQuantity();
        if ($quantity > $available) {
            throw new InsufficientStockException($item->getProductVariant()->getSku(), $quantity, $available);
        }
        $item->setQuantityReserved($item->getQuantityReserved() + $quantity);
    }

    public function releaseReservation(InventoryItem $item, int $quantity): void
    {
        $this->assertPositive($quantity);
        $newReserved = $item->getQuantityReserved() - $quantity;
        if ($newReserved < 0) {
            throw new \LogicException('Cannot release more stock than is currently reserved.');
        }
        $item->setQuantityReserved($newReserved);
    }

    /**
     * Converts a reservation into a real deduction once an order ships:
     * removes the units from both onHand and reserved.
     */
    public function fulfillReservation(InventoryItem $item, int $quantity): void
    {
        $this->assertPositive($quantity);
        if ($quantity > $item->getQuantityReserved()) {
            throw new \LogicException('Cannot fulfill more than is reserved.');
        }
        $newOnHand = $item->getQuantityOnHand() - $quantity;
        if ($newOnHand < 0) {
            throw new NegativeInventoryException($item->getProductVariant()->getSku(), $newOnHand);
        }
        $item->setQuantityOnHand($newOnHand);
        $item->setQuantityReserved($item->getQuantityReserved() - $quantity);
    }

    public function receiveStock(InventoryItem $item, int $quantity): void
    {
        $this->assertPositive($quantity);
        $item->setQuantityOnHand($item->getQuantityOnHand() + $quantity);
    }

    public function adjustStock(InventoryItem $item, int $delta): void
    {
        if ($delta === 0) {
            throw new \InvalidArgumentException('Adjustment delta must not be zero.');
        }
        $newOnHand = $item->getQuantityOnHand() + $delta;
        if ($newOnHand < 0) {
            throw new NegativeInventoryException($item->getProductVariant()->getSku(), $newOnHand);
        }
        if ($newOnHand < $item->getQuantityReserved()) {
            throw new \LogicException('Adjustment would leave fewer units on hand than are currently reserved.');
        }
        $item->setQuantityOnHand($newOnHand);
    }

    /**
     * Moves stock out of a source item (must have enough *available*,
     * unreserved stock) in preparation for a transfer. Returns the quantity
     * removed so the caller can add it to the destination item.
     */
    public function removeForTransfer(InventoryItem $source, int $quantity): void
    {
        $this->assertPositive($quantity);
        if ($quantity > $source->getAvailableQuantity()) {
            throw new InsufficientStockException($source->getProductVariant()->getSku(), $quantity, $source->getAvailableQuantity());
        }
        $source->setQuantityOnHand($source->getQuantityOnHand() - $quantity);
    }

    public function restockReturn(InventoryItem $item, int $quantity): void
    {
        $this->receiveStock($item, $quantity);
    }

    private function assertPositive(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be a positive integer.');
        }
    }
}
