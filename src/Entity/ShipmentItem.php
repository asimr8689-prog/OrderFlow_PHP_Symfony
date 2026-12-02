<?php

namespace App\Entity;

use App\Repository\ShipmentItemRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ShipmentItemRepository::class)]
#[ORM\Table(name: 'shipment_items')]
class ShipmentItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Shipment::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    private Shipment $shipment;

    #[ORM\ManyToOne(targetEntity: OrderItem::class)]
    #[ORM\JoinColumn(nullable: false)]
    private OrderItem $orderItem;

    #[ORM\Column(type: 'integer')]
    private int $quantity;

    public function __construct(Shipment $shipment, OrderItem $orderItem, int $quantity)
    {
        $this->shipment = $shipment;
        $this->orderItem = $orderItem;
        $this->quantity = $quantity;
        $shipment->addItem($this);
    }

    public function getId(): ?int { return $this->id; }
    public function getOrderItem(): OrderItem { return $this->orderItem; }
    public function getQuantity(): int { return $this->quantity; }
}
