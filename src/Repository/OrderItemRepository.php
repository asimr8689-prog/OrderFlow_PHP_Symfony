<?php

namespace App\Repository;

use App\Entity\OrderItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OrderItem>
 */
class OrderItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrderItem::class);
    }

    /**
     * @return array{product_variant_id:int, sku:string, name:string, total_qty:int, total_revenue:string}[]
     */
    public function findBestSelling(int $limit = 10): array
    {
        return $this->createQueryBuilder('oi')
            ->select('IDENTITY(oi.productVariant) AS product_variant_id, SUM(oi.quantity) AS total_qty, SUM(oi.lineTotal) AS total_revenue')
            ->groupBy('oi.productVariant')
            ->orderBy('total_qty', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }
}
