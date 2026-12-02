<?php

namespace App\Repository;

use App\Entity\Organization;
use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * @return Product[]
     */
    public function search(Organization $organization, ?string $term, ?int $categoryId, int $page, int $limit): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.organization = :org')->setParameter('org', $organization)
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->orderBy('p.name', 'ASC');

        if ($term !== null && $term !== '') {
            $qb->andWhere('p.name LIKE :term')->setParameter('term', '%'.$term.'%');
        }
        if ($categoryId !== null) {
            $qb->andWhere('p.category = :cat')->setParameter('cat', $categoryId);
        }

        return $qb->getQuery()->getResult();
    }

    public function countSearch(Organization $organization, ?string $term, ?int $categoryId): int
    {
        $qb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.organization = :org')->setParameter('org', $organization);

        if ($term !== null && $term !== '') {
            $qb->andWhere('p.name LIKE :term')->setParameter('term', '%'.$term.'%');
        }
        if ($categoryId !== null) {
            $qb->andWhere('p.category = :cat')->setParameter('cat', $categoryId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
