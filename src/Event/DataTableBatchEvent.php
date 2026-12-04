<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Event;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;

final class DataTableBatchEvent extends DataTableEvent
{
    /**
     * @param iterable<mixed, mixed> $items
     */
    public function __construct(
        DataTableInterface $dataTable,
        private readonly iterable $items,
    ) {
        parent::__construct($dataTable);
    }

    /**
     * @return iterable<mixed, mixed>
     */
    public function getItems(): iterable
    {
        return $this->items;
    }
}
