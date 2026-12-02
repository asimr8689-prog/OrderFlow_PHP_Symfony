<?php

namespace App\Entity;

use App\Enum\PaymentStatus;
use App\Repository\PaymentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaymentRepository::class)]
#[ORM\Table(name: 'payments')]
#[ORM\UniqueConstraint(name: 'uniq_payment_idempotency_key', columns: ['idempotency_key'])]
class Payment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Order $order;

    #[ORM\Column(length: 80)]
    private string $idempotencyKey;

    #[ORM\Column(length: 32)]
    private string $provider;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $providerReference = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $amount;

    #[ORM\Column(type: 'string', enumType: PaymentStatus::class, length: 20)]
    private PaymentStatus $status = PaymentStatus::PENDING;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $processedAt = null;

    /** @var Collection<int, Refund> */
    #[ORM\OneToMany(mappedBy: 'payment', targetEntity: Refund::class, cascade: ['persist'])]
    private Collection $refunds;

    public function __construct(Order $order, string $idempotencyKey, string $provider, string $amount)
    {
        $this->order = $order;
        $this->idempotencyKey = $idempotencyKey;
        $this->provider = $provider;
        $this->amount = $amount;
        $this->createdAt = new \DateTimeImmutable();
        $this->refunds = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getOrder(): Order { return $this->order; }
    public function getIdempotencyKey(): string { return $this->idempotencyKey; }
    public function getProviderReference(): ?string { return $this->providerReference; }
    public function setProviderReference(?string $ref): void { $this->providerReference = $ref; }
    public function getAmount(): string { return $this->amount; }
    public function getStatus(): PaymentStatus { return $this->status; }

    public function markSuccessful(string $providerReference): void
    {
        $this->status = PaymentStatus::SUCCESSFUL;
        $this->providerReference = $providerReference;
        $this->processedAt = new \DateTimeImmutable();
    }

    public function markFailed(): void
    {
        $this->status = PaymentStatus::FAILED;
        $this->processedAt = new \DateTimeImmutable();
    }

    /** @return Collection<int, Refund> */
    public function getRefunds(): Collection { return $this->refunds; }

    public function addRefund(Refund $refund): void
    {
        $this->refunds->add($refund);
        $totalRefunded = $this->getTotalRefunded();
        $this->status = $totalRefunded >= (float) $this->amount
            ? PaymentStatus::REFUNDED
            : PaymentStatus::PARTIALLY_REFUNDED;
    }

    public function getTotalRefunded(): float
    {
        $total = 0.0;
        foreach ($this->refunds as $refund) {
            $total += (float) $refund->getAmount();
        }

        return $total;
    }

    public function getRemainingRefundable(): float
    {
        return round((float) $this->amount - $this->getTotalRefunded(), 2);
    }
}
