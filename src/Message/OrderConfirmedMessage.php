<?php

namespace App\Message;

/**
 * Dispatched when an order moves from pending to confirmed. Triggers
 * confirmation-email and downstream processing (spec 3.G) asynchronously
 * via Symfony Messenger over a Redis transport.
 */
final class OrderConfirmedMessage
{
    public function __construct(
        public readonly int $orderId,
        public readonly string $idempotencyKey,
    ) {
    }
}
