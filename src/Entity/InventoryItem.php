<?php

namespace App\Entity;

use App\Repository\InventoryItemRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Warehouse-specific stock level for a single product variant.
 *
 * `quantityOnHand` is the physically counted stock. `quantityReserved` is
 * stock already committed to pending orders but not yet deducted.
 * Sellable/available quantity = quantityOnHand - quantityReserved, and is
 * never allowed to go negative (enforced in StockReservationService /
 * InventoryService, and backed by a DB CHECK constraint in the migration).
 */
#[ORM\Entity(repositoryClass: InventoryItemRepository::class)]
#[ORM\Table(name: 'inventory_items')]
#[ORM\UniqueConstraint(name: 'uniq_inventory_variant_warehouse', columns: ['product_variant_id', 'warehouse_id'])]
class InventoryItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ProductVariant::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ProductVariant $productVariant;

    #[ORM\ManyToOne(targetEntity: Warehouse::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Warehouse $warehouse;

    #[ORM\Column(type: 'integer')]
    private int $quantityOnHand = 0;

    #[ORM\Column(type: 'integer')]
    private int $quantityReserved = 0;

    #[ORM\Column(type: 'integer')]
    private int $lowStockThreshold = 10;

    #[ORM\Column(type: 'integer')]
    private int $version = 1;

    public function __construct(ProductVariant $productVariant, Warehouse $warehouse)
    {
        $this->productVariant = $productVariant;
        $this->warehouse = $warehouse;
    }

    public function getId(): ?int { return $this->id; }
    public function getProductVariant(): ProductVariant { return $this->productVariant; }
    public function getWarehouse(): Warehouse { return $this->warehouse; }
    public function getQuantityOnHand(): int { return $this->quantityOnHand; }
    public function getQuantityReserved(): int { return $this->quantityReserved; }
    public function getAvailableQuantity(): int { return $this->quantityOnHand - $this->quantityReserved; }
    public function getLowStockThreshold(): int { return $this->lowStockThreshold; }
    public function setLowStockThreshold(int $threshold): void { $this->lowStockThreshold = $threshold; }
    public function isLowStock(): bool { return $this->getAvailableQuantity() <= $this->lowStockThreshold; }

    public function setQuantityOnHand(int $qty): void { $this->quantityOnHand = $qty; }
    public function setQuantityReserved(int $qty): void { $this->quantityReserved = $qty; }
    public function getVersion(): int { return $this->version; }
}
