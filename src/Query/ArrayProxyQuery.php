<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Query;

use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * @template TData = mixed
 *
 * @implements ProxyQueryInterface<TData>
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/data-sources
 */
class ArrayProxyQuery implements ProxyQueryInterface
{
    private array $originalData;
    private array $sortedData;
    private ?PaginationData $paginationData = null;
    private readonly bool $isPrePaginated;
    private readonly PropertyAccessorInterface $propertyAccessor;

    /**
     * @param array<array-key, TData> $data
     */
    public function __construct(
        private array $data,
        private ?int $totalItemCount = null,
    ) {
        $this->originalData = $this->data;
        $this->sortedData = $this->data;
        $this->isPrePaginated = $this->totalItemCount !== null;
        $this->totalItemCount ??= count($this->data);
        $this->propertyAccessor = PropertyAccess::createPropertyAccessor();
    }

    public function sort(SortingData $sortingData): void
    {
        $sortedColumns = array_filter(
            $sortingData->getColumns(),
            static fn (SortingColumnData $column): bool => $column->getDirection() !== null,
        );

        $this->data = $this->sortRows(array_values($this->originalData), array_values($sortedColumns));
        $this->sortedData = $this->data;

        if ($this->paginationData !== null) {
            $this->paginate($this->paginationData);
        }
    }

    public function paginate(PaginationData $paginationData): void
    {
        if ($this->isPrePaginated) {
            return;
        }

        $this->paginationData = $paginationData;

        $this->data = array_slice(
            $this->sortedData,
            $paginationData->getOffset(),
            $paginationData->getPerPage(),
        );
    }

    public function isPrePaginated(): bool
    {
        return $this->isPrePaginated;
    }

    public function getResult(): ResultSetInterface
    {
        return new ResultSet(
            iterator: new \ArrayIterator($this->data),
            currentPageItemCount: count($this->data),
            totalItemCount: $this->totalItemCount,
        );
    }

    /**
     * @invariant The row positions come before the rows, so tied rows keep their order and are never compared.
     *
     * @param list<TData>             $rows
     * @param list<SortingColumnData> $columns
     *
     * @return list<TData>
     */
    private function sortRows(array $rows, array $columns): array
    {
        $sortArguments = [];

        foreach ($columns as $column) {
            $propertyPath = $column->getPropertyPath();
            $isAscending = $column->getDirection() === \SortDirection::Ascending;
            $sortValues = [];

            /** @var array|object $row */
            foreach ($rows as $row) {
                $sortValues[] = $this->propertyAccessor->getValue($row, $propertyPath);
            }

            $sortArguments[] = $sortValues;
            $sortArguments[] = $isAscending ? \SORT_ASC : \SORT_DESC;
        }

        $sortArguments[] = array_keys($rows);
        $sortArguments[] = &$rows;

        array_multisort(...$sortArguments);

        return $rows;
    }
}
