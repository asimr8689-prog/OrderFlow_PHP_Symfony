<?php

namespace App\Service;

use Psr\Log\LoggerInterface;

/**
 * Simulated notification sender. Per spec section 3.G, no real email
 * provider is wired up - notifications are logged (structured logging,
 * spec section 3.I) rather than actually delivered, and the interface is
 * shaped so a real Symfony Mailer-backed implementation could be swapped
 * in without touching any caller.
 */
class NotificationService
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function sendOrderConfirmation(string $toEmail, string $orderNumber): void
    {
        $this->logger->info('Simulated email: order confirmation', [
            'to' => $toEmail,
            'order_number' => $orderNumber,
            'template' => 'order_confirmation',
        ]);
    }

    public function sendShipmentNotification(string $toEmail, string $orderNumber, string $trackingReference): void
    {
        $this->logger->info('Simulated email: shipment notification', [
            'to' => $toEmail,
            'order_number' => $orderNumber,
            'tracking_reference' => $trackingReference,
            'template' => 'shipment_notification',
        ]);
    }

    public function sendLowStockAlert(string $sku, int $available, int $threshold): void
    {
        $this->logger->warning('Simulated email: low stock alert', [
            'sku' => $sku,
            'available' => $available,
            'threshold' => $threshold,
            'template' => 'low_stock_alert',
        ]);
    }
}
