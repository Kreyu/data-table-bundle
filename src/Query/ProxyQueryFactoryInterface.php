<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Query;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/data-sources
 */
interface ProxyQueryFactoryInterface
{
    public function create(mixed $data): ProxyQueryInterface;

    public function supports(mixed $data): bool;
}
