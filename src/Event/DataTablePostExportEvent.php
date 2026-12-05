<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Event;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportData;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;

/**
 * @template TData = mixed
 *
 * @extends DataTableEvent<TData>
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/exporting
 */
final class DataTablePostExportEvent extends DataTableEvent
{
    /**
     * @param DataTableInterface<TData> $dataTable
     */
    public function __construct(
        DataTableInterface $dataTable,
        private readonly ExportData $exportData,
        private ExportFile $exportFile,
    ) {
        parent::__construct($dataTable);
    }

    public function getExportData(): ExportData
    {
        return $this->exportData;
    }

    public function getExportFile(): ExportFile
    {
        return $this->exportFile;
    }

    public function setExportFile(ExportFile $exportFile): void
    {
        $this->exportFile = $exportFile;
    }
}
