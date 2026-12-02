<?php

namespace App\Entity;

use App\Enum\ShipmentStatus;
use App\Repository\ShipmentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ShipmentRepository::class)]
#[ORM\Table(name: 'shipments')]
#[ORM\UniqueConstraint(name: 'uniq_tracking_reference', columns: ['tracking_reference'])]
class Shipment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Order $order;

    #[ORM\ManyToOne(targetEntity: Warehouse::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Warehouse $warehouse;

    #[ORM\Column(length: 64)]
    private string $shippingProvider;

    #[ORM\Column(length: 64)]
    private string $trackingReference;

    #[ORM\Column(type: 'string', enumType: ShipmentStatus::class, length: 20)]
    private ShipmentStatus $status = ShipmentStatus::PENDING;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deliveredAt = null;

    /** @var Collection<int, ShipmentEvent> */
    #[ORM\OneToMany(mappedBy: 'shipment', targetEntity: ShipmentEvent::class, cascade: ['persist'])]
    private Collection $events;

    /** @var Collection<int, ShipmentItem> */
    #[ORM\OneToMany(mappedBy: 'shipment', targetEntity: ShipmentItem::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    public function __construct(Order $order, Warehouse $warehouse, string $shippingProvider, string $trackingReference)
    {
        $this->order = $order;
        $this->warehouse = $warehouse;
        $this->shippingProvider = $shippingProvider;
        $this->trackingReference = $trackingReference;
        $this->createdAt = new \DateTimeImmutable();
        $this->events = new ArrayCollection();
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getOrder(): Order { return $this->order; }
    public function getWarehouse(): Warehouse { return $this->warehouse; }
    public function getTrackingReference(): string { return $this->trackingReference; }
    public function getStatus(): ShipmentStatus { return $this->status; }

    public function setStatus(ShipmentStatus $status): void
    {
        $this->status = $status;
        if ($status === ShipmentStatus::DELIVERED) {
            $this->deliveredAt = new \DateTimeImmutable();
        }
    }

    /** @return Collection<int, ShipmentEvent> */
    public function getEvents(): Collection { return $this->events; }
    public function addEvent(ShipmentEvent $event): void { $this->events->add($event); }

    /** @return Collection<int, ShipmentItem> */
    public function getItems(): Collection { return $this->items; }
    public function addItem(ShipmentItem $item): void { $this->items->add($item); }
}
