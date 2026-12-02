<?php

namespace App\Entity;

use App\Enum\OrderStatus;
use App\Repository\OrderStatusHistoryRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderStatusHistoryRepository::class)]
#[ORM\Table(name: 'order_status_history')]
class OrderStatusHistory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'statusHistory')]
    #[ORM\JoinColumn(nullable: false)]
    private Order $order;

    #[ORM\Column(type: 'string', enumType: OrderStatus::class, length: 16, nullable: true)]
    private ?OrderStatus $fromStatus;

    #[ORM\Column(type: 'string', enumType: OrderStatus::class, length: 16)]
    private OrderStatus $toStatus;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $changedBy;

    #[ORM\Column]
    private \DateTimeImmutable $changedAt;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $note = null;

    public function __construct(Order $order, ?OrderStatus $from, OrderStatus $to, ?User $changedBy = null, ?string $note = null)
    {
        $this->order = $order;
        $this->fromStatus = $from;
        $this->toStatus = $to;
        $this->changedBy = $changedBy;
        $this->note = $note;
        $this->changedAt = new \DateTimeImmutable();
        $order->addStatusHistory($this);
    }

    public function getId(): ?int { return $this->id; }
    public function getFromStatus(): ?OrderStatus { return $this->fromStatus; }
    public function getToStatus(): OrderStatus { return $this->toStatus; }
    public function getChangedAt(): \DateTimeImmutable { return $this->changedAt; }
    public function getNote(): ?string { return $this->note; }
}
