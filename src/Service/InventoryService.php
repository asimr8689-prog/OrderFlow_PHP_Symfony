<?php

namespace App\Service;

use App\Entity\InventoryItem;
use App\Entity\ProductVariant;
use App\Entity\StockMovement;
use App\Entity\User;
use App\Entity\Warehouse;
use App\Enum\StockMovementType;
use App\Repository\InventoryItemRepository;
use App\Repository\StockMovementRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Orchestrates inventory mutations: wraps InventoryMathService (the pure
 * invariant-enforcing logic) with persistence, a database transaction, and
 * an immutable StockMovement ledger entry for every change - the audit
 * trail required by spec section 3.I.
 */
class InventoryService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly InventoryItemRepository $items,
        private readonly StockMovementRepository $movements,
        private readonly InventoryMathService $math,
    ) {
    }

    public function getOrCreate(ProductVariant $variant, Warehouse $warehouse): InventoryItem
    {
        $item = $this->items->findOneForUpdate($variant, $warehouse);
        if ($item === null) {
            $item = new InventoryItem($variant, $warehouse);
            $this->em->persist($item);
            $this->em->flush();
        }

        return $item;
    }

    public function receive(InventoryItem $item, int $quantity, ?User $actor = null, ?string $note = null): StockMovement
    {
        return $this->em->wrapInTransaction(function () use ($item, $quantity, $actor, $note) {
            $this->math->receiveStock($item, $quantity);
            $movement = new StockMovement($item->getProductVariant(), $item->getWarehouse(), StockMovementType::RECEIPT, $quantity, $item->getQuantityOnHand());
            $movement->setPerformedBy($actor);
            $movement->setNote($note);
            $this->em->persist($movement);
            $this->em->flush();

            return $movement;
        });
    }

    public function adjust(InventoryItem $item, int $delta, ?User $actor = null, ?string $note = null): StockMovement
    {
        return $this->em->wrapInTransaction(function () use ($item, $delta, $actor, $note) {
            $this->math->adjustStock($item, $delta);
            $type = $delta > 0 ? StockMovementType::ADJUSTMENT_INCREASE : StockMovementType::ADJUSTMENT_DECREASE;
            $movement = new StockMovement($item->getProductVariant(), $item->getWarehouse(), $type, $delta, $item->getQuantityOnHand());
            $movement->setPerformedBy($actor);
            $movement->setNote($note);
            $this->em->persist($movement);
            $this->em->flush();

            return $movement;
        });
    }

    /**
     * @return InventoryItem[]
     */
    public function lowStockReport(Warehouse $warehouse): array
    {
        return $this->items->findLowStock($warehouse);
    }
}
