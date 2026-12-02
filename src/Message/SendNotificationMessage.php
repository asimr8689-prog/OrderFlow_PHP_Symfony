<?php

namespace App\Message;

final class SendNotificationMessage
{
    public const TYPE_ORDER_CONFIRMATION = 'order_confirmation';
    public const TYPE_SHIPMENT_NOTIFICATION = 'shipment_notification';
    public const TYPE_LOW_STOCK_ALERT = 'low_stock_alert';

    /**
     * @param array<string, string|int> $payload
     */
    public function __construct(
        public readonly string $type,
        public readonly array $payload,
        public readonly string $idempotencyKey,
    ) {
    }
}
