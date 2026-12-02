<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\Payment;
use App\Repository\PaymentRepository;
use App\Service\PaymentAdapter\PaymentAdapterInterface;
use Doctrine\ORM\EntityManagerInterface;

class PaymentService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PaymentRepository $payments,
        private readonly PaymentAdapterInterface $adapter,
        private readonly PaymentMathService $math,
        private readonly string $providerName = 'simulated',
    ) {
    }

    public function charge(Order $order, string $idempotencyKey, float $amount): Payment
    {
        return $this->em->wrapInTransaction(function () use ($order, $idempotencyKey, $amount) {
            $existing = $this->payments->findOneByIdempotencyKey($idempotencyKey);
            $this->math->assertNotDuplicate($existing);

            $payment = new Payment($order, $idempotencyKey, $this->providerName, number_format($amount, 2, '.', ''));
            $this->em->persist($payment);
            $this->em->flush();

            $result = $this->adapter->charge($idempotencyKey, $amount);
            if ($result->successful) {
                $payment->markSuccessful($result->providerReference);
            } else {
                $payment->markFailed();
            }
            $this->em->flush();

            return $payment;
        });
    }
}
