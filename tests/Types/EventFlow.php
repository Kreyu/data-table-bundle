<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Types;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableBatchEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableExportEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableExportProgressEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableFiltrationEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTablePaginationEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTablePersonalizationEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTablePostExportEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableSortingEvent;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportData;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User;

use function Mago\confirm;

final class EventFlow
{
    /**
     * @param DataTableInterface<User> $dataTable
     */
    public function __construct(
        private readonly DataTableInterface $dataTable,
    ) {}

    public function confirmEvents(
        PaginationData $paginationData,
        SortingData $sortingData,
        FiltrationData $filtrationData,
        PersonalizationData $personalizationData,
        ExportData $exportData,
        ExportFile $exportFile,
    ): void {
        $events = [
            new DataTableEvent($this->dataTable),
            new DataTablePaginationEvent($this->dataTable, $paginationData),
            new DataTableSortingEvent($this->dataTable, $sortingData),
            new DataTableFiltrationEvent($this->dataTable, $filtrationData),
            new DataTablePersonalizationEvent($this->dataTable, $personalizationData),
            new DataTableExportEvent($this->dataTable, $exportData),
            new DataTableExportProgressEvent($this->dataTable, $exportData, 1, null),
            new DataTablePostExportEvent($this->dataTable, $exportData, $exportFile),
            new DataTableBatchEvent($this->dataTable, [new User()]),
        ];

        foreach ($events as $event) {
            confirm(
                $event->getDataTable(),
                type: 'Kreyu\Bundle\DataTableBundle\DataTableInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
            );
        }

        $batchEvent = new DataTableBatchEvent($this->dataTable, [new User()]);

        foreach ($batchEvent->getItems() as $user) {
            confirm($user, type: 'Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User');
        }
    }
}
