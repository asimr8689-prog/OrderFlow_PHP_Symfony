<?php

namespace App\Entity;

use App\Repository\OrderItemRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderItemRepository::class)]
#[ORM\Table(name: 'order_items')]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    private Order $order;

    #[ORM\ManyToOne(targetEntity: ProductVariant::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ProductVariant $productVariant;

    #[ORM\Column(type: 'integer')]
    private int $quantity;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $unitPrice;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $lineTotal;

    #[ORM\Column(type: 'integer')]
    private int $shippedQuantity = 0;

    public function __construct(Order $order, ProductVariant $productVariant, int $quantity, string $unitPrice)
    {
        $this->order = $order;
        $this->productVariant = $productVariant;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
        $this->lineTotal = number_format((float) $unitPrice * $quantity, 2, '.', '');
        $order->addItem($this);
    }

    public function getId(): ?int { return $this->id; }
    public function getOrder(): Order { return $this->order; }
    public function getProductVariant(): ProductVariant { return $this->productVariant; }
    public function getQuantity(): int { return $this->quantity; }
    public function getUnitPrice(): string { return $this->unitPrice; }
    public function getLineTotal(): string { return $this->lineTotal; }
    public function getShippedQuantity(): int { return $this->shippedQuantity; }

    public function addShippedQuantity(int $qty): void
    {
        $this->shippedQuantity = min($this->quantity, $this->shippedQuantity + $qty);
    }
}
