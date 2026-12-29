<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Request;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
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
}
