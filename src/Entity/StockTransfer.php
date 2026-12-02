<?php

namespace App\Entity;

use App\Repository\StockTransferRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StockTransferRepository::class)]
#[ORM\Table(name: 'stock_transfers')]
class StockTransfer
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ProductVariant::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ProductVariant $productVariant;

    #[ORM\ManyToOne(targetEntity: Warehouse::class)]
    #[ORM\JoinColumn(nullable: false, name: 'source_warehouse_id')]
    private Warehouse $sourceWarehouse;

    #[ORM\ManyToOne(targetEntity: Warehouse::class)]
    #[ORM\JoinColumn(nullable: false, name: 'destination_warehouse_id')]
    private Warehouse $destinationWarehouse;

    #[ORM\Column(type: 'integer')]
    private int $quantity;

    #[ORM\Column(length: 16)]
    private string $status = self::STATUS_PENDING;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $initiatedBy = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    public function __construct(ProductVariant $productVariant, Warehouse $source, Warehouse $destination, int $quantity)
    {
        if ($source === $destination) {
            throw new \InvalidArgumentException('Source and destination warehouse must differ.');
        }
        $this->productVariant = $productVariant;
        $this->sourceWarehouse = $source;
        $this->destinationWarehouse = $destination;
        $this->quantity = $quantity;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getProductVariant(): ProductVariant { return $this->productVariant; }
    public function getSourceWarehouse(): Warehouse { return $this->sourceWarehouse; }
    public function getDestinationWarehouse(): Warehouse { return $this->destinationWarehouse; }
    public function getQuantity(): int { return $this->quantity; }
    public function getStatus(): string { return $this->status; }
    public function setInitiatedBy(?User $user): void { $this->initiatedBy = $user; }

    public function complete(): void
    {
        $this->status = self::STATUS_COMPLETED;
        $this->completedAt = new \DateTimeImmutable();
    }

    public function cancel(): void { $this->status = self::STATUS_CANCELLED; }
}
