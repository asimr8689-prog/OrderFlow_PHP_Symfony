<?php

namespace App\Entity;

use App\Enum\ShipmentStatus;
use App\Repository\ShipmentEventRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ShipmentEventRepository::class)]
#[ORM\Table(name: 'shipment_events')]
class ShipmentEvent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Shipment::class, inversedBy: 'events')]
    #[ORM\JoinColumn(nullable: false)]
    private Shipment $shipment;

    #[ORM\Column(type: 'string', enumType: ShipmentStatus::class, length: 20)]
    private ShipmentStatus $status;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $location = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private \DateTimeImmutable $occurredAt;

    public function __construct(Shipment $shipment, ShipmentStatus $status, ?string $location = null, ?string $description = null)
    {
        $this->shipment = $shipment;
        $this->status = $status;
        $this->location = $location;
        $this->description = $description;
        $this->occurredAt = new \DateTimeImmutable();
        $shipment->addEvent($this);
    }

    public function getId(): ?int { return $this->id; }
    public function getStatus(): ShipmentStatus { return $this->status; }
    public function getOccurredAt(): \DateTimeImmutable { return $this->occurredAt; }
}
