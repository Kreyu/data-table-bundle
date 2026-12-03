<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Event;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportData;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;

final class DataTablePostExportEvent extends DataTableEvent
{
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
