<?php

namespace App\Entity;

use App\Enum\OrderStatus;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'orders')]
#[ORM\UniqueConstraint(name: 'uniq_order_number', columns: ['order_number'])]
#[ORM\Index(columns: ['status'], name: 'idx_order_status')]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Organization::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Organization $organization;

    #[ORM\Column(length: 32)]
    private string $orderNumber;

    #[ORM\Column(length: 180)]
    private string $customerEmail;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $customerName = null;

    #[ORM\Column(type: 'string', enumType: OrderStatus::class, length: 16)]
    private OrderStatus $status = OrderStatus::PENDING;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $subtotal = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $taxAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $shippingAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $discountAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $totalAmount = '0.00';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shippingAddress = null;

    #[ORM\ManyToOne(targetEntity: Warehouse::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Warehouse $fulfillmentWarehouse = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $createdBy = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderItem::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    /** @var Collection<int, OrderStatusHistory> */
    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderStatusHistory::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $statusHistory;

    public function __construct(Organization $organization, string $orderNumber, string $customerEmail)
    {
        $this->organization = $organization;
        $this->orderNumber = $orderNumber;
        $this->customerEmail = $customerEmail;
        $this->createdAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
        $this->statusHistory = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getOrganization(): Organization { return $this->organization; }
    public function getOrderNumber(): string { return $this->orderNumber; }
    public function getCustomerEmail(): string { return $this->customerEmail; }
    public function getCustomerName(): ?string { return $this->customerName; }
    public function setCustomerName(?string $name): void { $this->customerName = $name; }
    public function getStatus(): OrderStatus { return $this->status; }

    public function setStatus(OrderStatus $status): void
    {
        $this->status = $status;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getSubtotal(): string { return $this->subtotal; }
    public function getTaxAmount(): string { return $this->taxAmount; }
    public function getShippingAmount(): string { return $this->shippingAmount; }
    public function getDiscountAmount(): string { return $this->discountAmount; }
    public function getTotalAmount(): string { return $this->totalAmount; }

    public function setTotals(string $subtotal, string $tax, string $shipping, string $discount, string $total): void
    {
        $this->subtotal = $subtotal;
        $this->taxAmount = $tax;
        $this->shippingAmount = $shipping;
        $this->discountAmount = $discount;
        $this->totalAmount = $total;
    }

    public function getShippingAddress(): ?string { return $this->shippingAddress; }
    public function setShippingAddress(?string $address): void { $this->shippingAddress = $address; }
    public function getFulfillmentWarehouse(): ?Warehouse { return $this->fulfillmentWarehouse; }
    public function setFulfillmentWarehouse(?Warehouse $warehouse): void { $this->fulfillmentWarehouse = $warehouse; }
    public function getCreatedBy(): ?User { return $this->createdBy; }
    public function setCreatedBy(?User $user): void { $this->createdBy = $user; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /** @return Collection<int, OrderItem> */
    public function getItems(): Collection { return $this->items; }

    public function addItem(OrderItem $item): void
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
        }
    }

    /** @return Collection<int, OrderStatusHistory> */
    public function getStatusHistory(): Collection { return $this->statusHistory; }

    public function addStatusHistory(OrderStatusHistory $entry): void
    {
        $this->statusHistory->add($entry);
    }

    public function isFullyShipped(): bool
    {
        foreach ($this->items as $item) {
            if ($item->getShippedQuantity() < $item->getQuantity()) {
                return false;
            }
        }

        return true;
    }

    public function isPartiallyFulfilled(): bool
    {
        $anyShipped = false;
        $allShipped = true;
        foreach ($this->items as $item) {
            if ($item->getShippedQuantity() > 0) {
                $anyShipped = true;
            }
            if ($item->getShippedQuantity() < $item->getQuantity()) {
                $allShipped = false;
            }
        }

        return $anyShipped && !$allShipped;
    }
}
