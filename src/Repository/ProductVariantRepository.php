<?php

namespace App\Repository;

use App\Entity\ProductVariant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProductVariant>
 */
class ProductVariantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductVariant::class);
    }

    public function findOneBySku(string $sku): ?ProductVariant
    {
        return $this->findOneBy(['sku' => $sku]);
    }

    public function findOneByBarcode(string $barcode): ?ProductVariant
    {
        return $this->findOneBy(['barcode' => $barcode]);
    }
}
