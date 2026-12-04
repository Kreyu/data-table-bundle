<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Request;

use Kreyu\Bundle\DataTableBundle\DataTableView;

interface UrlQueryParametersResolverInterface
{
    /**
     * @param list<string> $except
     *
     * @return array<array-key, mixed>
     */
    public function resolve(DataTableView $dataTableView, array $except = []): array;
}
