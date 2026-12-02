<?php

namespace App\Repository;

use App\Entity\InventoryItem;
use App\Entity\ProductVariant;
use App\Entity\Warehouse;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<InventoryItem>
 */
class InventoryItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InventoryItem::class);
    }

    public function findOneForUpdate(ProductVariant $variant, Warehouse $warehouse): ?InventoryItem
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.productVariant = :variant')->setParameter('variant', $variant)
            ->andWhere('i.warehouse = :warehouse')->setParameter('warehouse', $warehouse)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult();
    }

    /**
     * @return InventoryItem[]
     */
    public function findLowStock(Warehouse $warehouse): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.warehouse = :warehouse')->setParameter('warehouse', $warehouse)
            ->andWhere('(i.quantityOnHand - i.quantityReserved) <= i.lowStockThreshold')
            ->getQuery()
            ->getResult();
    }
}
