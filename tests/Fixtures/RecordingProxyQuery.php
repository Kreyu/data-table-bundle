<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Fixtures;

use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Query\ArrayProxyQuery;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Query\ResultSetInterface;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;

final class RecordingProxyQuery implements ProxyQueryInterface
{
    /** @var list<mixed> */
    private array $filterValues = [];

    /** @var list<string> */
    private array $sortedColumnNames = [];

    public function addFilterValue(mixed $value): void
    {
        $this->filterValues[] = $value;
    }

    /**
     * @return list<mixed>
     */
    public function getFilterValues(): array
    {
        return $this->filterValues;
    }

    /**
     * @return list<string>
     */
    public function getSortedColumnNames(): array
    {
        return $this->sortedColumnNames;
    }

    public function sort(SortingData $sortingData): void
    {
        $this->sortedColumnNames = [];

        foreach ($sortingData->getColumns() as $column) {
            $this->sortedColumnNames[] = $column->getName();
        }
    }

    public function paginate(PaginationData $paginationData): void {}

    public function getResult(): ResultSetInterface
    {
        return (new ArrayProxyQuery([]))->getResult();
    }
}
