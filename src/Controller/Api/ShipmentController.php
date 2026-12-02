<?php

namespace App\Controller\Api;

use App\Enum\ShipmentStatus;
use App\Repository\OrderItemRepository;
use App\Repository\OrderRepository;
use App\Repository\ShipmentRepository;
use App\Repository\WarehouseRepository;
use App\Security\OrderVoter;
use App\Service\ShipmentService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[Route('/api/shipments')]
final class ShipmentController
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly OrderRepository $orders,
        private readonly OrderItemRepository $orderItems,
        private readonly WarehouseRepository $warehouses,
        private readonly ShipmentRepository $shipments,
        private readonly Security $security,
    ) {
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $order = $this->orders->findOneByOrderNumber((string) $data['orderNumber']);
        $warehouse = $this->warehouses->findOneByCode((string) $data['warehouseCode']);
        if ($order === null || $warehouse === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }
        $this->security->isGranted(OrderVoter::MANAGE, $order) || throw new AccessDeniedException();

        $lines = [];
        foreach ((array) ($data['lines'] ?? []) as $line) {
            $orderItem = $this->orderItems->find((int) $line['orderItemId']);
            if ($orderItem === null) {
                continue;
            }
            $lines[] = ['orderItem' => $orderItem, 'quantity' => (int) $line['quantity']];
        }

        $shipment = $this->shipmentService->createShipment($order, $warehouse, (string) $data['provider'], $lines);

        return new JsonResponse(['id' => $shipment->getId(), 'trackingReference' => $shipment->getTrackingReference()], 201);
    }

    #[Route('/{trackingReference}', methods: ['GET'])]
    public function get(string $trackingReference): JsonResponse
    {
        $shipment = $this->shipments->findOneByTrackingReference($trackingReference);
        if ($shipment === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }

        return new JsonResponse([
            'trackingReference' => $shipment->getTrackingReference(),
            'status' => $shipment->getStatus()->value,
            'provider' => $shipment->getWarehouse()->getCode(),
        ]);
    }

    #[Route('/{trackingReference}/events', methods: ['POST'])]
    public function addEvent(string $trackingReference, Request $request): JsonResponse
    {
        $shipment = $this->shipments->findOneByTrackingReference($trackingReference);
        if ($shipment === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }
        $this->security->isGranted(OrderVoter::MANAGE, $shipment->getOrder()) || throw new AccessDeniedException();

        $data = json_decode($request->getContent(), true) ?? [];
        $status = ShipmentStatus::from((string) $data['status']);
        $this->shipmentService->advanceStatus($shipment, $status, $data['location'] ?? null, $data['description'] ?? null);

        return new JsonResponse(['status' => $shipment->getStatus()->value]);
    }
}
