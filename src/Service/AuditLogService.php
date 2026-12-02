<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class AuditLogService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * @param array<string, mixed>|null $context
     */
    public function record(?User $actor, string $action, string $entityType, ?int $entityId, ?array $context = null): void
    {
        $log = new \App\Entity\AuditLog($actor, $action, $entityType, $entityId, $context);
        $this->em->persist($log);
        $this->em->flush();
    }
}
