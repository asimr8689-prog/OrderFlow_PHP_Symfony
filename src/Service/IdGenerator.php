<?php

namespace App\Service;

/**
 * Pure, dependency-free ID/reference generator. No I/O, no framework
 * dependency - safe to unit test directly.
 */
class IdGenerator
{
    public function generateOrderNumber(\DateTimeImmutable $now, int $sequence): string
    {
        return sprintf('ORD-%s-%06d', $now->format('Ymd'), $sequence);
    }

    public function generateTrackingReference(string $provider, int $sequence): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $provider) ?: 'GEN', 0, 3));

        return sprintf('%s%010d', $prefix, $sequence);
    }

    public function generateIdempotencyKey(string $orderNumber, string $salt): string
    {
        return hash('sha256', $orderNumber.'|'.$salt);
    }
}
