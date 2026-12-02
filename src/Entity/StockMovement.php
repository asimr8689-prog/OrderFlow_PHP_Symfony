<?php

namespace App\Entity;

use App\Enum\StockMovementType;
use App\Repository\StockMovementRepository;
use Doctrine\ORM\Mapping as ORM;

/** Immutable append-only ledger entry: the audit trail for every inventory change. */
#[ORM\Entity(repositoryClass: StockMovementRepository::class)]
#[ORM\Table(name: 'stock_movements')]
#[ORM\Index(columns: ['product_variant_id', 'warehouse_id'], name: 'idx_movement_variant_warehouse')]
class StockMovement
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

    #[ORM\Column(type: 'string', enumType: StockMovementType::class, length: 32)]
    private StockMovementType $type;

    #[ORM\Column(type: 'integer')]
    private int $quantityDelta;

    #[ORM\Column(type: 'integer')]
    private int $resultingQuantityOnHand;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $referenceType = null;

    #[ORM\Column(type: 'bigint', nullable: true)]
    private ?int $referenceId = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $note = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $performedBy = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        ProductVariant $productVariant,
        Warehouse $warehouse,
        StockMovementType $type,
        int $quantityDelta,
        int $resultingQuantityOnHand,
    ) {
        $this->productVariant = $productVariant;
        $this->warehouse = $warehouse;
        $this->type = $type;
        $this->quantityDelta = $quantityDelta;
        $this->resultingQuantityOnHand = $resultingQuantityOnHand;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getType(): StockMovementType { return $this->type; }
    public function getQuantityDelta(): int { return $this->quantityDelta; }
    public function getResultingQuantityOnHand(): int { return $this->resultingQuantityOnHand; }
    public function setReference(string $type, int $id): void { $this->referenceType = $type; $this->referenceId = $id; }
    public function setNote(?string $note): void { $this->note = $note; }
    public function setPerformedBy(?User $user): void { $this->performedBy = $user; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
