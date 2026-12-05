<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query;

use Doctrine\ORM\QueryBuilder;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/extensibility
 */
interface AliasResolverInterface
{
    public function resolve(string $queryPath, QueryBuilder $queryBuilder): string;
}
