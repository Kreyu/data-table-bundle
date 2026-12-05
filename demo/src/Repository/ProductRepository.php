<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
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
     * @invariant Columns, filters and grouping read "category.name": renaming the "category" alias breaks them.
     */
    public function createWithCategoryQueryBuilder(): QueryBuilder
    {
        return $this
            ->createQueryBuilder('product')
            ->innerJoin('product.category', 'category')
            ->addSelect('category')
        ;
    }

    public function addSearchCondition(QueryBuilder $queryBuilder, string $search, string $parameterName): void
    {
        $queryBuilder
            ->andWhere(sprintf('LOWER(product.name) LIKE :%1$s OR LOWER(product.code) LIKE :%1$s', $parameterName))
            ->setParameter($parameterName, '%'.mb_strtolower($search).'%')
        ;
    }

    /**
     * @return array<string, ProductGroupTotal>
     */
    public function sumByCategory(QueryBuilder $tableQueryBuilder): array
    {
        $rows = (clone $tableQueryBuilder)
            ->select('category.name AS categoryName, COUNT(product.id) AS productCount, SUM(product.priceCents) AS priceCents')
            ->resetDQLPart('orderBy')
            ->groupBy('category.name')
            ->setFirstResult(0)
            ->setMaxResults(null)
            ->getQuery()
            ->getArrayResult()
        ;

        $totals = [];

        foreach ($rows as $row) {
            $totals[$row['categoryName']] = new ProductGroupTotal((int) $row['productCount'], (int) $row['priceCents']);
        }

        return $totals;
    }

    /**
     * @param list<int> $ids
     *
     * @return list<Product>
     */
    public function findByIds(array $ids): array
    {
        return $this
            ->createWithCategoryQueryBuilder()
            ->where('product.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('product.id')
            ->getQuery()
            ->getResult()
        ;
    }
}
