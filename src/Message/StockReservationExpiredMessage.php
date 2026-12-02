<?php

namespace App\Message;

final class StockReservationExpiredMessage
{
    public function __construct(
        public readonly int $reservationId,
        public readonly string $idempotencyKey,
    ) {
    }
}
