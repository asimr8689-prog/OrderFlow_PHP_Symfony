<?php

namespace App\EventSubscriber;

use App\Entity\Order;
use App\Service\AuditLogService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;

/**
 * Appends an audit-log entry whenever an Order is updated, protecting
 * against unauthorized or unexplained inventory/order modifications
 * (spec 3.I) by keeping an independent trail outside the main tables.
 */
#[AsEntityListener(event: Events::postUpdate, method: 'postUpdate', entity: Order::class)]
final class AuditLogSubscriber
{
    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function postUpdate(Order $order, PostUpdateEventArgs $args): void
    {
        $this->auditLog->record(
            $order->getCreatedBy(),
            'order.updated',
            'Order',
            $order->getId(),
            ['status' => $order->getStatus()->value],
        );
    }
}
