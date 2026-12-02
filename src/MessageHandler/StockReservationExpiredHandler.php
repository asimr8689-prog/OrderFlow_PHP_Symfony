<?php

namespace App\MessageHandler;

use App\Message\StockReservationExpiredMessage;
use App\Repository\StockReservationRepository;
use App\Service\IdempotencyService;
use App\Service\StockReservationService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Releases a stock reservation that has expired (e.g. an order left
 * "pending" too long without payment). Idempotent: releasing an
 * already-released reservation is a safe no-op, additionally guarded by
 * IdempotencyService so a redelivered message never double-releases.
 */
#[AsMessageHandler]
final class StockReservationExpiredHandler
{
    public function __construct(
        private readonly StockReservationRepository $reservations,
        private readonly StockReservationService $reservationService,
        private readonly IdempotencyService $idempotency,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(StockReservationExpiredMessage $message): void
    {
        $this->idempotency->once($message->idempotencyKey, function () use ($message) {
            $reservation = $this->reservations->find($message->reservationId);
            if ($reservation === null || !$reservation->isActive()) {
                return;
            }
            $this->reservationService->release($reservation);
            $this->logger->info('Released expired stock reservation', ['reservation_id' => $message->reservationId]);
        });
    }
}
