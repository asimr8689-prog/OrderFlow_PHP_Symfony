<?php

namespace App\Service;

/**
 * Pure order-pricing calculator: subtotal, tax, shipping, discount, total.
 * Deliberately has zero framework/entity dependency so it is trivially and
 * deterministically unit testable.
 */
class PricingService
{
    /**
     * @param array<int, array{unitPrice: float, quantity: int}> $lines
     */
    public function calculateSubtotal(array $lines): float
    {
        $subtotal = 0.0;
        foreach ($lines as $line) {
            $subtotal += $line['unitPrice'] * $line['quantity'];
        }

        return round($subtotal, 2);
    }

    public function calculateTax(float $subtotal, float $taxRatePercent): float
    {
        return round($subtotal * ($taxRatePercent / 100), 2);
    }

    public function calculateDiscount(float $subtotal, ?float $percentOff, ?float $flatOff): float
    {
        $discount = 0.0;
        if ($percentOff !== null) {
            $discount += $subtotal * ($percentOff / 100);
        }
        if ($flatOff !== null) {
            $discount += $flatOff;
        }

        return round(min($discount, $subtotal), 2);
    }

    /**
     * @param array<int, array{unitPrice: float, quantity: int}> $lines
     *
     * @return array{subtotal: float, tax: float, shipping: float, discount: float, total: float}
     */
    public function calculateOrderTotals(
        array $lines,
        float $taxRatePercent,
        float $shippingFee,
        ?float $discountPercent = null,
        ?float $discountFlat = null,
    ): array {
        $subtotal = $this->calculateSubtotal($lines);
        $discount = $this->calculateDiscount($subtotal, $discountPercent, $discountFlat);
        $taxableAmount = max(0.0, $subtotal - $discount);
        $tax = $this->calculateTax($taxableAmount, $taxRatePercent);
        $total = round($taxableAmount + $tax + $shippingFee, 2);

        return [
            'subtotal' => $subtotal,
            'tax' => $tax,
            'shipping' => round($shippingFee, 2),
            'discount' => $discount,
            'total' => $total,
        ];
    }
}
