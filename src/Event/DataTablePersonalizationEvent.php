<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Event;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationData;

/**
 * @template TData = mixed
 *
 * @extends DataTableEvent<TData>
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/personalization
 */
class DataTablePersonalizationEvent extends DataTableEvent
{
    /**
     * @param DataTableInterface<TData> $dataTable
     */
    public function __construct(
        DataTableInterface $dataTable,
        private PersonalizationData $personalizationData,
    ) {
        parent::__construct($dataTable);
    }

    public function getPersonalizationData(): PersonalizationData
    {
        return $this->personalizationData;
    }

    public function setPersonalizationData(PersonalizationData $personalizationData): void
    {
        $this->personalizationData = $personalizationData;
    }
}
