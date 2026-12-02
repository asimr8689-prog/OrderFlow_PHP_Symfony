<?php

namespace App\Service;

use App\Entity\InventoryItem;
use App\Entity\Order;
use App\Entity\StockMovement;
use App\Entity\StockReservation;
use App\Enum\StockMovementType;
use App\Repository\StockMovementRepository;
use App\Repository\StockReservationRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Reserves/releases/fulfills stock for an order against a single
 * (pessimistically locked) InventoryItem row, keeping the StockReservation
 * and StockMovement ledgers in sync.
 */
class StockReservationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly StockReservationRepository $reservations,
        private readonly StockMovementRepository $movements,
        private readonly InventoryMathService $math,
    ) {
    }

    public function reserve(Order $order, InventoryItem $item, int $quantity): StockReservation
    {
        return $this->em->wrapInTransaction(function () use ($order, $item, $quantity) {
            $this->math->reserve($item, $quantity);
            $reservation = new StockReservation($order, $item, $quantity);
            $movement = new StockMovement($item->getProductVariant(), $item->getWarehouse(), StockMovementType::RESERVATION, $quantity, $item->getQuantityOnHand());
            $movement->setReference('order', (int) $order->getId());
            $this->em->persist($reservation);
            $this->em->persist($movement);
            $this->em->flush();

            return $reservation;
        });
    }

    public function release(StockReservation $reservation): void
    {
        $this->em->wrapInTransaction(function () use ($reservation) {
            $item = $reservation->getInventoryItem();
            $this->math->releaseReservation($item, $reservation->getQuantity());
            $reservation->release();
            $movement = new StockMovement($item->getProductVariant(), $item->getWarehouse(), StockMovementType::RESERVATION_RELEASE, -$reservation->getQuantity(), $item->getQuantityOnHand());
            $movement->setReference('order', (int) $reservation->getOrder()->getId());
            $this->em->persist($movement);
            $this->em->flush();
        });
    }

    public function fulfill(StockReservation $reservation): void
    {
        $this->em->wrapInTransaction(function () use ($reservation) {
            $item = $reservation->getInventoryItem();
            $this->math->fulfillReservation($item, $reservation->getQuantity());
            $reservation->fulfill();
            $movement = new StockMovement($item->getProductVariant(), $item->getWarehouse(), StockMovementType::SALE_DEDUCTION, -$reservation->getQuantity(), $item->getQuantityOnHand());
            $movement->setReference('order', (int) $reservation->getOrder()->getId());
            $this->em->persist($movement);
            $this->em->flush();
        });
    }
}
