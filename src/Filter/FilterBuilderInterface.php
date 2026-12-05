<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Filter;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/components/filters
 */
interface FilterBuilderInterface extends FilterConfigBuilderInterface
{
    public function getFilter(): FilterInterface;
}
