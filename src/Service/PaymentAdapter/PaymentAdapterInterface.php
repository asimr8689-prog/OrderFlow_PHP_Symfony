<?php

namespace App\Service\PaymentAdapter;

/**
 * Contract every payment-provider adapter must implement. OrderFlow only
 * ships a simulated adapter (see SimulatedPaymentAdapter) - no real payment
 * gateway is contacted anywhere in this project.
 */
interface PaymentAdapterInterface
{
    public function charge(string $idempotencyKey, float $amount, string $currency = 'USD'): PaymentResult;

    public function refund(string $providerReference, float $amount): PaymentResult;
}
