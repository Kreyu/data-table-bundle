<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Event;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;

/**
 * @template TData = mixed
 *
 * @extends DataTableEvent<TData>
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/sorting
 */
class DataTableSortingEvent extends DataTableEvent
{
    /**
     * @param DataTableInterface<TData> $dataTable
     */
    public function __construct(
        DataTableInterface $dataTable,
        private SortingData $sortingData,
    ) {
        parent::__construct($dataTable);
    }

    public function getSortingData(): SortingData
    {
        return $this->sortingData;
    }

    public function setSortingData(SortingData $sortingData): void
    {
        $this->sortingData = $sortingData;
    }
}
