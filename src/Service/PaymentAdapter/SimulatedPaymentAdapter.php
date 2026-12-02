<?php

namespace App\Service\PaymentAdapter;

/**
 * Simulated payment-provider adapter. Deliberately does NOT contact any
 * real payment gateway. Successful by default; the failure rate is
 * configurable (PAYMENT_SIMULATED_FAILURE_RATE) purely for exercising
 * failure-handling code paths in tests/demos.
 */
final class SimulatedPaymentAdapter implements PaymentAdapterInterface
{
    public function __construct(private readonly float $simulatedFailureRate = 0.0)
    {
    }

    public function charge(string $idempotencyKey, float $amount, string $currency = 'USD'): PaymentResult
    {
        if ($amount <= 0) {
            return new PaymentResult(false, '', 'Amount must be positive.');
        }

        if ($this->shouldSimulateFailure($idempotencyKey)) {
            return new PaymentResult(false, '', 'Simulated decline by payment provider.');
        }

        return new PaymentResult(true, 'SIM-CHG-'.substr(hash('sha256', $idempotencyKey), 0, 20));
    }

    public function refund(string $providerReference, float $amount): PaymentResult
    {
        if ($amount <= 0) {
            return new PaymentResult(false, '', 'Amount must be positive.');
        }

        return new PaymentResult(true, 'SIM-RFD-'.substr(hash('sha256', $providerReference.$amount), 0, 20));
    }

    private function shouldSimulateFailure(string $seed): bool
    {
        if ($this->simulatedFailureRate <= 0.0) {
            return false;
        }
        // Deterministic pseudo-random draw from the seed so simulated
        // failures are reproducible in tests rather than flaky.
        $hash = crc32($seed);
        $draw = ($hash % 10000) / 10000;

        return $draw < $this->simulatedFailureRate;
    }
}
