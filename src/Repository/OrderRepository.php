<?php

namespace App\Repository;

use App\Entity\Order;
use App\Entity\Organization;
use App\Enum\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function findOneByOrderNumber(string $orderNumber): ?Order
    {
        return $this->findOneBy(['orderNumber' => $orderNumber]);
    }

    /**
     * @return Order[]
     */
    public function search(Organization $organization, ?OrderStatus $status, int $page, int $limit): array
    {
        $qb = $this->createQueryBuilder('o')
            ->andWhere('o.organization = :org')->setParameter('org', $organization)
            ->orderBy('o.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if ($status !== null) {
            $qb->andWhere('o.status = :status')->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<string, int>
     */
    public function countByStatus(Organization $organization): array
    {
        $rows = $this->createQueryBuilder('o')
            ->select('o.status AS status, COUNT(o.id) AS cnt')
            ->andWhere('o.organization = :org')->setParameter('org', $organization)
            ->groupBy('o.status')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $status = $row['status'] instanceof OrderStatus ? $row['status']->value : $row['status'];
            $result[$status] = (int) $row['cnt'];
        }

        return $result;
    }
}
