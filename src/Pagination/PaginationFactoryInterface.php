<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Pagination;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/pagination
 */
interface PaginationFactoryInterface
{
    /**
     * @throws CurrentPageOutOfRangeException
     */
    public function create(PaginationContext $context): PaginationInterface;
}
