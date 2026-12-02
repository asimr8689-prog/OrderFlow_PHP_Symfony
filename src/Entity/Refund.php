<?php

namespace App\Entity;

use App\Repository\RefundRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RefundRepository::class)]
#[ORM\Table(name: 'refunds')]
class Refund
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Payment::class, inversedBy: 'refunds')]
    #[ORM\JoinColumn(nullable: false)]
    private Payment $payment;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $amount;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $reason = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $providerReference = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Payment $payment, string $amount, ?string $reason = null)
    {
        $this->payment = $payment;
        $this->amount = $amount;
        $this->reason = $reason;
        $this->createdAt = new \DateTimeImmutable();
        $payment->addRefund($this);
    }

    public function getId(): ?int { return $this->id; }
    public function getPayment(): Payment { return $this->payment; }
    public function getAmount(): string { return $this->amount; }
    public function getReason(): ?string { return $this->reason; }
    public function setProviderReference(?string $ref): void { $this->providerReference = $ref; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
