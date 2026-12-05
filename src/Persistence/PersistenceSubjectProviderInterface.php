<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Persistence;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/persistence
 */
interface PersistenceSubjectProviderInterface
{
    /**
     * @throws PersistenceSubjectNotFoundException
     */
    public function provide(): PersistenceSubjectInterface;
}
