<?php

namespace App\Service;

use App\Entity\Payment;
use App\Exception\DuplicatePaymentException;
use App\Exception\RefundExceedsPaymentException;

/**
 * Pure payment/refund guard logic, independent of any payment gateway.
 */
class PaymentMathService
{
    public function assertNotDuplicate(?Payment $existingPaymentForKey): void
    {
        if ($existingPaymentForKey !== null) {
            throw new DuplicatePaymentException($existingPaymentForKey->getIdempotencyKey());
        }
    }

    public function assertRefundAllowed(Payment $payment, float $requestedAmount): void
    {
        if ($requestedAmount <= 0) {
            throw new \InvalidArgumentException('Refund amount must be positive.');
        }
        $remaining = $payment->getRemainingRefundable();
        if ($requestedAmount > $remaining + 0.001) {
            throw new RefundExceedsPaymentException($requestedAmount, $remaining);
        }
    }
}
