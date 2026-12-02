<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Shipment;
use App\Entity\ShipmentEvent;
use App\Entity\ShipmentItem;
use App\Entity\StockReservation;
use App\Entity\Warehouse;
use App\Enum\ShipmentStatus;
use App\Repository\StockReservationRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Creates shipments (full or partial) for an order's reserved items,
 * converting each reservation into a real stock deduction via
 * StockReservationService::fulfill, and advances shipment status/tracking
 * events. Supports partial fulfillment: an order can have more than one
 * shipment, and OrderItem::shippedQuantity tracks progress per line.
 */
class ShipmentService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly StockReservationRepository $reservations,
        private readonly StockReservationService $reservationService,
        private readonly IdGenerator $idGenerator,
        private readonly ShipmentStateMachine $stateMachine,
    ) {
    }

    /**
     * @param array<int, array{orderItem: OrderItem, quantity: int}> $lines
     */
    public function createShipment(Order $order, Warehouse $warehouse, string $provider, array $lines): Shipment
    {
        return $this->em->wrapInTransaction(function () use ($order, $warehouse, $provider, $lines) {
            $sequence = random_int(1, 999999999);
            $tracking = $this->idGenerator->generateTrackingReference($provider, $sequence);
            $shipment = new Shipment($order, $warehouse, $provider, $tracking);

            foreach ($lines as $line) {
                /** @var OrderItem $orderItem */
                $orderItem = $line['orderItem'];
                $quantity = $line['quantity'];
                if ($orderItem->getShippedQuantity() + $quantity > $orderItem->getQuantity()) {
                    throw new \InvalidArgumentException('Cannot ship more than the ordered quantity for this line.');
                }

                $reservation = $this->findActiveReservationFor($order, $orderItem);
                if ($reservation !== null) {
                    $this->reservationService->fulfill($reservation);
                }

                $orderItem->addShippedQuantity($quantity);
                $shipmentItem = new ShipmentItem($shipment, $orderItem, $quantity);
                $this->em->persist($shipmentItem);
            }

            new ShipmentEvent($shipment, ShipmentStatus::PENDING, null, 'Shipment created');
            $this->em->persist($shipment);
            $this->em->flush();

            return $shipment;
        });
    }

    public function advanceStatus(Shipment $shipment, ShipmentStatus $to, ?string $location = null, ?string $description = null): void
    {
        $this->em->wrapInTransaction(function () use ($shipment, $to, $location, $description) {
            $this->stateMachine->assertCanTransition($shipment->getStatus(), $to);
            $shipment->setStatus($to);
            new ShipmentEvent($shipment, $to, $location, $description);
            $this->em->persist($shipment);
            $this->em->flush();
        });
    }

    private function findActiveReservationFor(Order $order, OrderItem $orderItem): ?StockReservation
    {
        foreach ($this->reservations->findBy(['order' => $order]) as $reservation) {
            if ($reservation->isActive() && $reservation->getInventoryItem()->getProductVariant() === $orderItem->getProductVariant()) {
                return $reservation;
            }
        }

        return null;
    }
}
