<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Event;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportData;

/**
 * @template TData = mixed
 *
 * @extends DataTableEvent<TData>
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/exporting#showing-the-progress
 */
final class DataTableExportProgressEvent extends DataTableEvent
{
    /**
     * @param DataTableInterface<TData> $dataTable
     */
    public function __construct(
        DataTableInterface $dataTable,
        private readonly ExportData $exportData,
        private readonly int $exportedItemCount,
        private readonly ?int $totalItemCount,
    ) {
        parent::__construct($dataTable);
    }

    public function getExportData(): ExportData
    {
        return $this->exportData;
    }

    public function getExportedItemCount(): int
    {
        return $this->exportedItemCount;
    }

    /**
     * @return int|null null when the data source doesn't count the exported rows
     */
    public function getTotalItemCount(): ?int
    {
        return $this->totalItemCount;
    }
}
