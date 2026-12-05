<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Filter;

use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/components/filters
 */
interface FilterHandlerInterface
{
    public function handle(ProxyQueryInterface $query, FilterData $data, FilterInterface $filter): void;
}
