<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Query;

use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;

/**
 * Collects what the user chose in the data table and passes it to a closure that returns the rows.
 *
 * @template TData = mixed
 *
 * @implements ProxyQueryInterface<TData>
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/data-sources
 */
final class CallbackProxyQuery implements ProxyQueryInterface
{
    private string $search = '';

    /**
     * @var array<string, FilterData>
     */
    private array $filters = [];

    /**
     * @var array<string, 'asc'|'desc'>
     */
    private array $sorting = [];

    /**
     * @var int<1, max>|null
     */
    private ?int $limit = null;

    /**
     * @var int<0, max>
     */
    private int $offset = 0;

    /**
     * @param \Closure(ListQuery): ResultSetInterface<TData> $callback
     */
    public function __construct(
        private readonly \Closure $callback,
    ) {}

    public function search(string $search): void
    {
        $this->search = $search;
    }

    public function filter(string $name, FilterData $data): void
    {
        $this->filters[$name] = $data;
    }

    public function sort(SortingData $sortingData): void
    {
        $this->sorting = [];

        foreach ($sortingData->getColumns() as $column) {
            $direction = $column->getDirectionValue();

            if ($direction === 'asc' || $direction === 'desc') {
                $this->sorting[(string) $column->getPropertyPath()] = $direction;
            }
        }
    }

    public function paginate(PaginationData $paginationData): void
    {
        $perPage = $paginationData->getPerPage();

        $this->limit = $perPage === null ? null : max(1, $perPage);
        $this->offset = max(0, $paginationData->getOffset());
    }

    public function getResult(): ResultSetInterface
    {
        $query = new ListQuery($this->search, $this->filters, $this->sorting, $this->limit, $this->offset);

        /** @var mixed $result */
        $result = ($this->callback)($query);

        if (!$result instanceof ResultSetInterface) {
            throw new LogicException(sprintf(
                'The closure passed to the data table must return "%s", "%s" returned. Use "ResultSet::fromArray($rows, $total)".',
                ResultSetInterface::class,
                get_debug_type($result),
            ));
        }

        return $result;
    }
}
