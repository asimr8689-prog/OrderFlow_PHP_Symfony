<?php

namespace App\MessageHandler;

use App\Message\SendNotificationMessage;
use App\Service\IdempotencyService;
use App\Service\NotificationService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SendNotificationHandler
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly IdempotencyService $idempotency,
    ) {
    }

    public function __invoke(SendNotificationMessage $message): void
    {
        $this->idempotency->once($message->idempotencyKey, function () use ($message) {
            match ($message->type) {
                SendNotificationMessage::TYPE_ORDER_CONFIRMATION => $this->notifications->sendOrderConfirmation(
                    (string) $message->payload['email'],
                    (string) $message->payload['order_number'],
                ),
                SendNotificationMessage::TYPE_SHIPMENT_NOTIFICATION => $this->notifications->sendShipmentNotification(
                    (string) $message->payload['email'],
                    (string) $message->payload['order_number'],
                    (string) $message->payload['tracking_reference'],
                ),
                SendNotificationMessage::TYPE_LOW_STOCK_ALERT => $this->notifications->sendLowStockAlert(
                    (string) $message->payload['sku'],
                    (int) $message->payload['available'],
                    (int) $message->payload['threshold'],
                ),
                default => throw new \InvalidArgumentException('Unknown notification type: '.$message->type),
            };
        });
    }
}
