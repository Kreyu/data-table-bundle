<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Query;

use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;

/**
 * @template TData = mixed
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/data-sources
 */
interface ProxyQueryInterface
{
    public function sort(SortingData $sortingData): void;

    public function paginate(PaginationData $paginationData): void;

    /**
     * @return ResultSetInterface<TData>
     */
    public function getResult(): ResultSetInterface;
}
