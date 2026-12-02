<?php

namespace App\Entity;

use App\Repository\StockReservationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StockReservationRepository::class)]
#[ORM\Table(name: 'stock_reservations')]
class StockReservation
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_RELEASED = 'released';
    public const STATUS_FULFILLED = 'fulfilled';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Order $order;

    #[ORM\ManyToOne(targetEntity: InventoryItem::class)]
    #[ORM\JoinColumn(nullable: false)]
    private InventoryItem $inventoryItem;

    #[ORM\Column(type: 'integer')]
    private int $quantity;

    #[ORM\Column(length: 16)]
    private string $status = self::STATUS_ACTIVE;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    public function __construct(Order $order, InventoryItem $inventoryItem, int $quantity, ?\DateTimeImmutable $expiresAt = null)
    {
        $this->order = $order;
        $this->inventoryItem = $inventoryItem;
        $this->quantity = $quantity;
        $this->expiresAt = $expiresAt;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getOrder(): Order { return $this->order; }
    public function getInventoryItem(): InventoryItem { return $this->inventoryItem; }
    public function getQuantity(): int { return $this->quantity; }
    public function getStatus(): string { return $this->status; }
    public function release(): void { $this->status = self::STATUS_RELEASED; }
    public function fulfill(): void { $this->status = self::STATUS_FULFILLED; }
    public function isActive(): bool { return $this->status === self::STATUS_ACTIVE; }
    public function getExpiresAt(): ?\DateTimeImmutable { return $this->expiresAt; }
}
