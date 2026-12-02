<?php

namespace App\Service;

use App\Entity\Organization;
use App\Entity\Warehouse;
use App\Repository\InventoryItemRepository;
use App\Repository\OrderItemRepository;
use App\Repository\OrderRepository;

/**
 * Read-only aggregation queries behind spec section 3.H (business reporting).
 * Thin wrappers around repository queries - the actual SQL/DQL lives in the
 * repositories so it can be reused by both the API and CSV export paths.
 */
class ReportingService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderItemRepository $orderItems,
        private readonly InventoryItemRepository $inventoryItems,
    ) {
    }

    /**
     * @return array<string, int>
     */
    public function orderStatusSummary(Organization $organization): array
    {
        return $this->orders->countByStatus($organization);
    }

    /**
     * @return array{product_variant_id:int, sku:string, name:string, total_qty:int, total_revenue:string}[]
     */
    public function bestSellingProducts(int $limit = 10): array
    {
        return $this->orderItems->findBestSelling($limit);
    }

    public function lowStockReport(Warehouse $warehouse): array
    {
        return $this->inventoryItems->findLowStock($warehouse);
    }
}
