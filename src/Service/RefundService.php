<?php

namespace App\Service;

use App\Entity\Payment;
use App\Entity\Refund;
use App\Service\PaymentAdapter\PaymentAdapterInterface;
use Doctrine\ORM\EntityManagerInterface;

class RefundService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PaymentAdapterInterface $adapter,
        private readonly PaymentMathService $math,
    ) {
    }

    public function refund(Payment $payment, float $amount, ?string $reason = null): Refund
    {
        return $this->em->wrapInTransaction(function () use ($payment, $amount, $reason) {
            $this->math->assertRefundAllowed($payment, $amount);

            $result = $this->adapter->refund((string) $payment->getProviderReference(), $amount);
            if (!$result->successful) {
                throw new \RuntimeException('Refund failed at payment provider: '.$result->failureReason);
            }

            $refund = new Refund($payment, number_format($amount, 2, '.', ''), $reason);
            $refund->setProviderReference($result->providerReference);
            $this->em->persist($refund);
            $this->em->persist($payment);
            $this->em->flush();

            return $refund;
        });
    }
}
