<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Event;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;

final class DataTableBatchEvent extends DataTableEvent
{
    /**
     * @param iterable<mixed, mixed> $items
     */
    public function __construct(
        DataTableInterface $dataTable,
        private readonly ProxyQueryInterface $query,
        private readonly iterable $items,
    ) {
        parent::__construct($dataTable);
    }

    public function getQuery(): ProxyQueryInterface
    {
        return $this->query;
    }

    /**
     * @return iterable<mixed, mixed>
     */
    public function getItems(): iterable
    {
        return $this->items;
    }
}
