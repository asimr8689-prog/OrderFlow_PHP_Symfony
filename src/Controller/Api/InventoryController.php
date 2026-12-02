<?php

namespace App\Controller\Api;

use App\Repository\ProductVariantRepository;
use App\Repository\WarehouseRepository;
use App\Security\InventoryVoter;
use App\Service\InventoryService;
use App\Service\StockTransferService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[Route('/api/inventory')]
final class InventoryController
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly StockTransferService $transferService,
        private readonly ProductVariantRepository $variants,
        private readonly WarehouseRepository $warehouses,
        private readonly Security $security,
    ) {
    }

    #[Route('/{sku}/{warehouseCode}', methods: ['GET'])]
    public function get(string $sku, string $warehouseCode): JsonResponse
    {
        $variant = $this->variants->findOneBySku($sku);
        $warehouse = $this->warehouses->findOneByCode($warehouseCode);
        if ($variant === null || $warehouse === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }
        $item = $this->inventoryService->getOrCreate($variant, $warehouse);

        return new JsonResponse([
            'sku' => $sku,
            'warehouse' => $warehouseCode,
            'onHand' => $item->getQuantityOnHand(),
            'reserved' => $item->getQuantityReserved(),
            'available' => $item->getAvailableQuantity(),
            'lowStock' => $item->isLowStock(),
        ]);
    }

    #[Route('/{sku}/{warehouseCode}/receive', methods: ['POST'])]
    public function receive(string $sku, string $warehouseCode, Request $request): JsonResponse
    {
        $this->security->isGranted(InventoryVoter::MANAGE_STOCK) || throw new AccessDeniedException();

        $variant = $this->variants->findOneBySku($sku);
        $warehouse = $this->warehouses->findOneByCode($warehouseCode);
        if ($variant === null || $warehouse === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }

        $data = json_decode($request->getContent(), true) ?? [];
        $item = $this->inventoryService->getOrCreate($variant, $warehouse);
        $this->inventoryService->receive($item, (int) $data['quantity'], $this->security->getUser(), $data['note'] ?? null);

        return new JsonResponse(['onHand' => $item->getQuantityOnHand()]);
    }

    #[Route('/{sku}/{warehouseCode}/adjust', methods: ['POST'])]
    public function adjust(string $sku, string $warehouseCode, Request $request): JsonResponse
    {
        $this->security->isGranted(InventoryVoter::MANAGE_STOCK) || throw new AccessDeniedException();

        $variant = $this->variants->findOneBySku($sku);
        $warehouse = $this->warehouses->findOneByCode($warehouseCode);
        if ($variant === null || $warehouse === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }

        $data = json_decode($request->getContent(), true) ?? [];
        $item = $this->inventoryService->getOrCreate($variant, $warehouse);
        $this->inventoryService->adjust($item, (int) $data['delta'], $this->security->getUser(), $data['note'] ?? null);

        return new JsonResponse(['onHand' => $item->getQuantityOnHand()]);
    }

    #[Route('/transfer', methods: ['POST'])]
    public function transfer(Request $request): JsonResponse
    {
        $this->security->isGranted(InventoryVoter::MANAGE_STOCK) || throw new AccessDeniedException();

        $data = json_decode($request->getContent(), true) ?? [];
        $variant = $this->variants->findOneBySku((string) $data['sku']);
        $source = $this->warehouses->findOneByCode((string) $data['sourceWarehouseCode']);
        $destination = $this->warehouses->findOneByCode((string) $data['destinationWarehouseCode']);
        if ($variant === null || $source === null || $destination === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }

        $transfer = $this->transferService->transfer($variant, $source, $destination, (int) $data['quantity'], $this->security->getUser());

        return new JsonResponse(['id' => $transfer->getId(), 'status' => $transfer->getStatus()], 201);
    }

    #[Route('/low-stock/{warehouseCode}', methods: ['GET'])]
    public function lowStock(string $warehouseCode): JsonResponse
    {
        $warehouse = $this->warehouses->findOneByCode($warehouseCode);
        if ($warehouse === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }

        $items = $this->inventoryService->lowStockReport($warehouse);

        return new JsonResponse(array_map(
            static fn ($i) => ['sku' => $i->getProductVariant()->getSku(), 'available' => $i->getAvailableQuantity(), 'threshold' => $i->getLowStockThreshold()],
            $items,
        ));
    }
}
