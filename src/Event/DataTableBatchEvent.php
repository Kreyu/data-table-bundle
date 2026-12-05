<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Event;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;

/**
 * @template TData = mixed
 *
 * @extends DataTableEvent<TData>
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/extensibility
 */
final class DataTableBatchEvent extends DataTableEvent
{
    /**
     * @param DataTableInterface<TData> $dataTable
     * @param iterable<mixed, TData>    $items
     */
    public function __construct(
        DataTableInterface $dataTable,
        private readonly iterable $items,
    ) {
        parent::__construct($dataTable);
    }

    /**
     * @return iterable<mixed, TData>
     */
    public function getItems(): iterable
    {
        return $this->items;
    }
}
