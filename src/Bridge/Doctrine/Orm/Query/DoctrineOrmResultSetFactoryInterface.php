<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query;

use Doctrine\ORM\Query;
use Doctrine\ORM\Tools\Pagination\CursorPage;
use Doctrine\ORM\Tools\Pagination\CursorPaginator;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Kreyu\Bundle\DataTableBundle\Query\ResultSet;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/extensibility
 */
interface DoctrineOrmResultSetFactoryInterface
{
    public function create(
        OffsetPaginator $paginator,
        Query $query,
        int $batchSize = 5000,
        bool $withCount = true,
    ): ResultSet;

    public function createFromCursorPage(CursorPage $page, bool $withCount): ResultSet;

    public function createFromCursorBatches(
        CursorPaginator $paginator,
        Query $query,
        CursorPage $firstBatch,
    ): ResultSet;
}
