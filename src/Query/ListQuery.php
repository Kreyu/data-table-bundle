<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Query;

use Kreyu\Bundle\DataTableBundle\Filter\FilterData;

/**
 * The rows a data table asks its closure for: search, filters, sorting and page chosen by the user.
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/data-sources
 */
final class ListQuery
{
    /**
     * @param array<string, mixed>        $filters values or {@see FilterData}, by filter name
     * @param array<string, 'asc'|'desc'> $sorting directions, by the "sort" option or name of the column
     * @param int<1, max>|null            $limit   null for every row
     * @param int<0, max>                 $offset
     */
    public function __construct(
        private readonly string $search = '',
        private readonly array $filters = [],
        private readonly array $sorting = [],
        private readonly ?int $limit = null,
        private readonly int $offset = 0,
    ) {}

    /**
     * Returns the text from the search field, or an empty string.
     */
    public function getSearch(): string
    {
        return $this->search;
    }

    /**
     * Returns the value of a filter, or null when the user didn't set it.
     */
    public function getFilter(string $name): mixed
    {
        return $this->getFilterData($name)?->getValue();
    }

    /**
     * Returns the value of a filter with the operator the user selected.
     */
    public function getFilterData(string $name): ?FilterData
    {
        /** @var mixed $filter */
        $filter = $this->filters[$name] ?? null;

        if ($filter === null || $filter instanceof FilterData) {
            return $filter;
        }

        return new FilterData($filter);
    }

    /**
     * @return array<string, 'asc'|'desc'>
     */
    public function getSorting(): array
    {
        return $this->sorting;
    }

    /**
     * Returns the number of rows on a page, or null when the table needs every row, such as in exports.
     *
     * @return int<1, max>|null
     */
    public function getLimit(): ?int
    {
        return $this->limit;
    }

    /**
     * @return int<0, max>
     */
    public function getOffset(): int
    {
        return $this->offset;
    }

    public function getPage(): int
    {
        return $this->limit === null ? 1 : intdiv($this->offset, $this->limit) + 1;
    }
}
