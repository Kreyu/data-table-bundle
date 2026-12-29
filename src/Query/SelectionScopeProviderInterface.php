<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Query;

/**
 * Implement it on a proxy query to keep rows selected in one set of data out of another.
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/data-sources
 */
interface SelectionScopeProviderInterface
{
    /**
     * Returns a text that describes the queried data without filters, sorting and pagination.
     */
    public function getSelectionScope(): string;
}
