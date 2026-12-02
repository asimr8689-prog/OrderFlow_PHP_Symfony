<?php

namespace App\MessageHandler;

use App\Message\OrderConfirmedMessage;
use App\Repository\OrderRepository;
use App\Service\IdempotencyService;
use App\Service\NotificationService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Handles the OrderConfirmedMessage: sends the (simulated) confirmation
 * email. Wrapped in IdempotencyService::once so a redelivered message (the
 * broker guarantees at-least-once delivery) never sends two emails for the
 * same order.
 */
#[AsMessageHandler]
final class OrderConfirmedHandler
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly NotificationService $notifications,
        private readonly IdempotencyService $idempotency,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(OrderConfirmedMessage $message): void
    {
        $processed = $this->idempotency->once($message->idempotencyKey, function () use ($message) {
            $order = $this->orders->find($message->orderId);
            if ($order === null) {
                $this->logger->error('OrderConfirmedHandler: order not found', ['order_id' => $message->orderId]);

                return;
            }
            $this->notifications->sendOrderConfirmation($order->getCustomerEmail(), $order->getOrderNumber());
        });

        if (!$processed) {
            $this->logger->info('OrderConfirmedHandler: duplicate message skipped', ['key' => $message->idempotencyKey]);
        }
    }
}
