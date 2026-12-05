<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator;

use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\CursorPaginator;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/extensibility
 */
interface PaginatorFactoryInterface
{
    /**
     * @param array<string, mixed> $hints
     */
    public function create(QueryBuilder $queryBuilder, Query $query, array $hints = []): OffsetPaginator;

    /**
     * @param array<string, mixed> $hints
     */
    public function createCursorPaginator(
        QueryBuilder $queryBuilder,
        Query $query,
        int $limit,
        array $hints = [],
    ): CursorPaginator;
}
