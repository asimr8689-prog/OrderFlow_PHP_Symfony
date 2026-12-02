<?php

namespace App\Service;

use App\Entity\ProductVariant;
use App\Entity\StockMovement;
use App\Entity\StockTransfer;
use App\Entity\User;
use App\Entity\Warehouse;
use App\Enum\StockMovementType;
use App\Repository\InventoryItemRepository;
use App\Repository\StockMovementRepository;
use App\Repository\StockTransferRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Moves stock between two warehouses atomically: removes from the source
 * (only if available/unreserved) and adds to the destination inside a
 * single DB transaction, so a failure partway through never leaves stock
 * "in limbo" - either both legs happen or neither does.
 */
class StockTransferService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly InventoryItemRepository $items,
        private readonly StockMovementRepository $movements,
        private readonly StockTransferRepository $transfers,
        private readonly InventoryMathService $math,
    ) {
    }

    public function transfer(ProductVariant $variant, Warehouse $source, Warehouse $destination, int $quantity, ?User $actor = null): StockTransfer
    {
        return $this->em->wrapInTransaction(function () use ($variant, $source, $destination, $quantity, $actor) {
            $sourceItem = $this->items->findOneForUpdate($variant, $source);
            if ($sourceItem === null) {
                throw new \App\Exception\InsufficientStockException($variant->getSku(), $quantity, 0);
            }
            $destinationItem = $this->items->findOneForUpdate($variant, $destination);
            if ($destinationItem === null) {
                $destinationItem = new \App\Entity\InventoryItem($variant, $destination);
                $this->em->persist($destinationItem);
            }

            $this->math->removeForTransfer($sourceItem, $quantity);
            $this->math->receiveStock($destinationItem, $quantity);

            $transfer = new StockTransfer($variant, $source, $destination, $quantity);
            $transfer->setInitiatedBy($actor);
            $transfer->complete();

            $outMovement = new StockMovement($variant, $source, StockMovementType::TRANSFER_OUT, -$quantity, $sourceItem->getQuantityOnHand());
            $inMovement = new StockMovement($variant, $destination, StockMovementType::TRANSFER_IN, $quantity, $destinationItem->getQuantityOnHand());

            $this->em->persist($transfer);
            $this->em->persist($outMovement);
            $this->em->persist($inMovement);
            $this->em->flush();

            return $transfer;
        });
    }
}
