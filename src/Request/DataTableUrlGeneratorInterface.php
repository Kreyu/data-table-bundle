<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Request;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Type\DataTableTypeInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/usage
 */
interface DataTableUrlGeneratorInterface
{
    /**
     * Returns a URL that opens the data table with its filters, sorting, page, items per page and column group.
     *
     * The state comes from the given data table or, for a type class, from the current request's query.
     * Other query parameters of the request are left out.
     *
     * @param DataTableInterface|class-string<DataTableTypeInterface> $dataTable
     * @param string|null                                             $route         route that shows the table, the current one by default
     * @param array<string, mixed>                                    $parameters    route and query parameters to add; they win over the state
     * @param UrlGeneratorInterface::ABSOLUTE_*                       $referenceType
     */
    public function generate(
        DataTableInterface|string $dataTable,
        ?string $route = null,
        array $parameters = [],
        int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH,
    ): string;

    /**
     * Returns a URL that opens the first page of the data table with exactly the given filters.
     *
     * The current filters, sorting, page, items per page and column group are left out.
     *
     * @param DataTableInterface|class-string<DataTableTypeInterface> $dataTable
     * @param array<string, mixed>                                    $filters       filter names as keys; values as the filter's form holds them (e.g. an enum, an entity or a date), or {@see FilterData} to set an operator
     * @param string|null                                             $route         route that shows the table, the current one by default
     * @param array<string, mixed>                                    $parameters    route and query parameters to add; they win over the filters
     * @param UrlGeneratorInterface::ABSOLUTE_*                       $referenceType
     *
     * @throws InvalidArgumentException when the data table has no such filter, or its form doesn't offer the value or operator
     */
    public function generateFiltered(
        DataTableInterface|string $dataTable,
        array $filters,
        ?string $route = null,
        array $parameters = [],
        int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH,
    ): string;
}
