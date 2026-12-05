<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Event;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * @template TData = mixed
 */
class DataTableEvent extends Event
{
    /**
     * @param DataTableInterface<TData> $dataTable
     */
    public function __construct(
        private readonly DataTableInterface $dataTable,
    ) {}

    /**
     * @return DataTableInterface<TData>
     */
    public function getDataTable(): DataTableInterface
    {
        return $this->dataTable;
    }
}
