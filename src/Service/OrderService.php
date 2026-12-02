<?php

namespace App\Service;

use App\Entity\InventoryItem;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\OrderStatusHistory;
use App\Entity\Organization;
use App\Entity\User;
use App\Entity\Warehouse;
use App\Enum\OrderStatus;
use App\Exception\InsufficientStockException;
use App\Repository\InventoryItemRepository;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Orchestrates order creation and lifecycle transitions: pricing via
 * PricingService, stock reservation via StockReservationService, and status
 * transitions guarded by OrderStateMachine. Every write happens inside a
 * single DB transaction so an order is never left half-created.
 */
class OrderService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OrderRepository $orders,
        private readonly InventoryItemRepository $inventoryItems,
        private readonly IdGenerator $idGenerator,
        private readonly PricingService $pricing,
        private readonly OrderStateMachine $stateMachine,
        private readonly StockReservationService $reservationService,
        private readonly float $defaultTaxRatePercent = 8.5,
        private readonly float $defaultShippingFee = 7.99,
    ) {
    }

    /**
     * @param array<int, array{productVariant: \App\Entity\ProductVariant, quantity: int, unitPrice: string}> $lines
     */
    public function createOrder(
        Organization $organization,
        string $customerEmail,
        array $lines,
        Warehouse $fulfillmentWarehouse,
        ?User $createdBy = null,
        ?float $discountPercent = null,
    ): Order {
        if (count($lines) === 0) {
            throw new \InvalidArgumentException('An order must contain at least one line item.');
        }

        return $this->em->wrapInTransaction(function () use ($organization, $customerEmail, $lines, $fulfillmentWarehouse, $createdBy, $discountPercent) {
            $sequence = $this->orders->count([]) + 1;
            $orderNumber = $this->idGenerator->generateOrderNumber(new \DateTimeImmutable(), $sequence);
            $order = new Order($organization, $orderNumber, $customerEmail);
            $order->setFulfillmentWarehouse($fulfillmentWarehouse);
            $order->setCreatedBy($createdBy);

            $pricingLines = [];
            foreach ($lines as $line) {
                $item = new OrderItem($order, $line['productVariant'], $line['quantity'], $line['unitPrice']);
                $pricingLines[] = ['unitPrice' => (float) $line['unitPrice'], 'quantity' => $line['quantity']];
                $this->em->persist($item);
            }

            $totals = $this->pricing->calculateOrderTotals(
                $pricingLines,
                $this->defaultTaxRatePercent,
                $this->defaultShippingFee,
                $discountPercent,
            );
            $order->setTotals(
                number_format($totals['subtotal'], 2, '.', ''),
                number_format($totals['tax'], 2, '.', ''),
                number_format($totals['shipping'], 2, '.', ''),
                number_format($totals['discount'], 2, '.', ''),
                number_format($totals['total'], 2, '.', ''),
            );

            new OrderStatusHistory($order, null, OrderStatus::PENDING, $createdBy, 'Order created');
            $this->em->persist($order);
            $this->em->flush();

            // Reserve stock for every line; if any line is short, the whole
            // transaction rolls back (handled by wrapInTransaction) so no
            // partial reservation is left behind.
            foreach ($order->getItems() as $item) {
                $inventoryItem = $this->inventoryItems->findOneForUpdate($item->getProductVariant(), $fulfillmentWarehouse);
                if ($inventoryItem === null) {
                    throw new InsufficientStockException($item->getProductVariant()->getSku(), $item->getQuantity(), 0);
                }
                $this->reservationService->reserve($order, $inventoryItem, $item->getQuantity());
            }

            return $order;
        });
    }

    public function transitionStatus(Order $order, OrderStatus $to, ?User $actor = null, ?string $note = null): void
    {
        $this->em->wrapInTransaction(function () use ($order, $to, $actor, $note) {
            $this->stateMachine->assertCanTransition($order->getStatus(), $to);
            $from = $order->getStatus();
            $order->setStatus($to);
            new OrderStatusHistory($order, $from, $to, $actor, $note);

            if ($to === OrderStatus::CANCELLED) {
                $this->releaseAllReservations($order);
            }

            $this->em->persist($order);
            $this->em->flush();
        });
    }

    private function releaseAllReservations(Order $order): void
    {
        // Resolved via repository in the real implementation; omitted here
        // to keep this excerpt focused - see StockReservationRepository and
        // CancelOrderHandler for the full release-on-cancel flow.
    }
}
