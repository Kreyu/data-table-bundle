<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator;

use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Expr\From;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\Query\Expr\OrderBy;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\CountWalker;
use Doctrine\ORM\Tools\Pagination\CursorPaginator;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;

class PaginatorFactory implements PaginatorFactoryInterface
{
    /**
     * @param array<string, mixed> $hints
     */
    public function create(QueryBuilder $queryBuilder, Query $query, array $hints = []): OffsetPaginator
    {
        $fetchJoinCollection = $this->shouldFetchJoinCollection($queryBuilder);

        $this->applyHints($queryBuilder, $query, $hints);

        return new OffsetPaginator($fetchJoinCollection, $this->resolveUseOutputWalkers($queryBuilder));
    }

    /**
     * @param array<string, mixed> $hints
     */
    public function createCursorPaginator(
        QueryBuilder $queryBuilder,
        Query $query,
        int $limit,
        array $hints = [],
    ): CursorPaginator {
        $queryProducesDuplicates = $this->shouldFetchJoinCollection($queryBuilder);

        $this->applyHints($queryBuilder, $query, $hints);

        return new CursorPaginator($limit, $queryProducesDuplicates, $this->resolveUseOutputWalkers($queryBuilder));
    }

    public function canDisableOutputWalkers(QueryBuilder $queryBuilder): bool
    {
        if (null !== $queryBuilder->getDQLPart('having')) {
            return false;
        }

        $hasGroupBy = $queryBuilder->getDQLPart('groupBy') !== [];

        if ($hasGroupBy) {
            return false;
        }

        /** @var list<From> $fromParts */
        $fromParts = $queryBuilder->getDQLPart('from');

        if (\count($fromParts) !== 1) {
            return false;
        }

        $fromPart = $fromParts[0];

        $classMetadata = $queryBuilder
            ->getEntityManager()
            ->getClassMetadata($fromPart->getFrom())
        ;

        $identifierFieldNames = $classMetadata->getIdentifierFieldNames();

        if (\count($identifierFieldNames) !== 1) {
            return false;
        }

        $identifierName = current($identifierFieldNames);

        if ($identifierName === false) {
            return false;
        }

        if ($classMetadata->hasAssociation($identifierName)) {
            return false;
        }

        if ($this->hasOrderByAssociation($queryBuilder)) {
            return false;
        }

        return true;
    }

    public function hasOrderByAssociation(QueryBuilder $queryBuilder): bool
    {
        /** @var array<string, list<Join>> $joinParts */
        $joinParts = $queryBuilder->getDQLPart('join');

        if ($joinParts === []) {
            return false;
        }

        /** @var list<OrderBy> $orderByParts */
        $orderByParts = $queryBuilder->getDQLPart('orderBy');

        if ($orderByParts === []) {
            return false;
        }

        $joinAliases = [];

        foreach ($joinParts as $joinPart) {
            foreach ($joinPart as $join) {
                $joinAlias = $join->getAlias();

                if ($joinAlias !== null) {
                    $joinAliases[] = $joinAlias;
                }
            }
        }

        foreach ($orderByParts as $orderByPart) {
            foreach ($orderByPart->getParts() as $part) {
                foreach ($joinAliases as $joinAlias) {
                    if (str_starts_with($part, $joinAlias.'.')) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @invariant Fetch-join only with a single identifier and without GROUP BY: it breaks on composite keys and groups.
     */
    private function shouldFetchJoinCollection(QueryBuilder $queryBuilder): bool
    {
        $rootEntity = current($queryBuilder->getRootEntities());

        if ($rootEntity === false) {
            throw new \RuntimeException('There are no root entities defined in the query.');
        }

        $identifierFieldNames = $queryBuilder
            ->getEntityManager()
            ->getClassMetadata($rootEntity)
            ->getIdentifierFieldNames()
        ;

        $hasSingleIdentifierName = \count($identifierFieldNames) === 1;
        $hasGroupBy = $queryBuilder->getDQLPart('groupBy') !== [];

        if (!$hasSingleIdentifierName || $hasGroupBy) {
            return false;
        }

        return $this->hasCollectionJoin($queryBuilder);
    }

    /**
     * @param array<string, mixed> $hints
     */
    private function applyHints(QueryBuilder $queryBuilder, Query $query, array $hints): void
    {
        $hasCollectionJoin = $this->hasCollectionJoin($queryBuilder);

        if (!$hasCollectionJoin) {
            $query->setHint(CountWalker::HINT_DISTINCT, false);
        }

        /** @var mixed $value */
        foreach ($hints as $name => $value) {
            $query->setHint($name, $value);
        }
    }

    /**
     * Joins that can't be resolved to an association count as collection joins.
     */
    private function hasCollectionJoin(QueryBuilder $queryBuilder): bool
    {
        /** @var array<string, list<Join>> $joinParts */
        $joinParts = $queryBuilder->getDQLPart('join');

        $entityClasses = array_combine($queryBuilder->getRootAliases(), $queryBuilder->getRootEntities());

        foreach ($joinParts as $joins) {
            foreach ($joins as $join) {
                $targetClass = $this->getToOneJoinTarget($queryBuilder, $join, $entityClasses);

                if ($targetClass === null) {
                    return true;
                }

                $entityClasses[(string) $join->getAlias()] = $targetClass;
            }
        }

        return false;
    }

    /**
     * @param array<string, class-string> $entityClasses entity class of each query alias
     *
     * @return class-string|null
     */
    private function getToOneJoinTarget(QueryBuilder $queryBuilder, Join $join, array $entityClasses): ?string
    {
        [$parentAlias, $associationName] = explode('.', $join->getJoin(), limit: 2) + [1 => ''];

        $parentClass = $entityClasses[$parentAlias] ?? null;

        if ($parentClass === null) {
            return null;
        }

        $parentMetadata = $queryBuilder->getEntityManager()->getClassMetadata($parentClass);
        $isToOneAssociation = $parentMetadata->isSingleValuedAssociation($associationName);

        if (!$isToOneAssociation) {
            return null;
        }

        return $parentMetadata->getAssociationTargetClass($associationName);
    }

    private function resolveUseOutputWalkers(QueryBuilder $queryBuilder): ?bool
    {
        $canDisableOutputWalkers = $this->canDisableOutputWalkers($queryBuilder);

        if ($canDisableOutputWalkers) {
            return false;
        }

        return null;
    }
}
