<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\DataCollector;

use Kreyu\Bundle\DataTableBundle\Action\ActionContext;
use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationView;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Util\ArrayUtil;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use Symfony\Bundle\FrameworkBundle\DataCollector\AbstractDataCollector;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\VarDumper\Caster\ClassStub;
use Symfony\Component\VarDumper\Cloner\Data;

/**
 * @psalm-type CollectedData = array<string, array{
 *     columns?: array<string, array<string, mixed>>,
 *     filters?: array<string, array<string, mixed>>,
 *     actions?: array<string, array<string, mixed>>,
 *     row_actions?: array<string, array<string, mixed>>,
 *     batch_actions?: array<string, array<string, mixed>>,
 *     column_template_warnings?: list<array<string, mixed>>,
 *     value_rows?: array<int, mixed>,
 *     ...<string, mixed>
 * }>
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/profiler
 */
class DataTableDataCollector extends AbstractDataCollector implements DataTableDataCollectorInterface
{
    public function __construct(
        private DataTableDataExtractorInterface $dataExtractor,
        private int $maxDepth = 3,
    ) {
        if (!class_exists(ClassStub::class)) {
            throw new \LogicException(sprintf(
                'Class "%s" needs the VarDumper component. Install "symfony/var-dumper" version 3.4 or above.',
                __CLASS__,
            ));
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        $this->data = $this->cloneVar($this->data)->withMaxDepth($this->maxDepth);

        return ['data' => $this->data];
    }

    public static function getTemplate(): ?string
    {
        return '@KreyuDataTable/data_collector/template.html.twig';
    }

    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void {}

    public function collectDataTable(DataTableInterface $dataTable): void
    {
        $dataTableName = $dataTable->getName();
        $collectedData = $this->getCollectedData();
        $collectedColumns = $collectedData[$dataTableName]['columns'] ?? [];
        $collectedFilters = $collectedData[$dataTableName]['filters'] ?? [];

        $collectedData[$dataTableName] = array_merge(
            $collectedData[$dataTableName] ?? [],
            $this->dataExtractor->extractDataTableConfiguration($dataTable),
            [
                'columns' => ArrayUtil::mapWithKeys(
                    fn (ColumnInterface $column) => [
                        $column->getName() => array_merge(
                            $collectedColumns[$column->getName()] ?? [],
                            $this->dataExtractor->extractColumnConfiguration($column),
                        ),
                    ],
                    $dataTable->getColumns(),
                ),
                'filters' => ArrayUtil::mapWithKeys(
                    fn (FilterInterface $filter) => [
                        $filter->getName() => array_merge(
                            $collectedFilters[$filter->getName()] ?? [],
                            $this->dataExtractor->extractFilterConfiguration($filter),
                        ),
                    ],
                    $dataTable->getFilters(),
                ),
                'actions' => ArrayUtil::mapWithKeys(
                    fn (ActionInterface $action) => [
                        $action->getName() => $this->dataExtractor->extractActionConfiguration($action),
                    ],
                    $dataTable->getActions(),
                ),
                'row_actions' => ArrayUtil::mapWithKeys(
                    fn (ActionInterface $action) => [
                        $action->getName() => $this->dataExtractor->extractActionConfiguration($action),
                    ],
                    $dataTable->getRowActions(),
                ),
                'batch_actions' => ArrayUtil::mapWithKeys(
                    fn (ActionInterface $action) => [
                        $action->getName() => $this->dataExtractor->extractActionConfiguration($action),
                    ],
                    $dataTable->getBatchActions(),
                ),
                'exporters' => ArrayUtil::mapWithKeys(
                    fn (ExporterInterface $exporter) => [
                        $exporter->getName() => $this->dataExtractor->extractExporterConfiguration($exporter),
                    ],
                    $dataTable->getExporters(),
                ),
            ],
        );

        $this->data = $collectedData;
    }

    public function collectDataTableView(DataTableInterface $dataTable, DataTableView $view): void
    {
        $dataTableName = $dataTable->getName();
        $collectedData = $this->getCollectedData();

        $collectedData[$dataTableName]['view_vars'] = ArrayUtil::ksort($view->vars);
        $collectedData[$dataTableName]['value_rows'] = [];
        $collectedData[$dataTableName]['total_count'] = $this->getTotalCount($dataTable, $view);

        $this->data = $collectedData;
    }

    public function collectColumnHeaderView(ColumnInterface $column, ColumnHeaderView $view): void
    {
        $dataTableName = $column->getDataTable()->getName();
        $collectedData = $this->getCollectedData();

        $collectedData[$dataTableName]['columns'][$column->getName()] = array_merge(
            $collectedData[$dataTableName]['columns'][$column->getName()] ?? [],
            $this->dataExtractor->extractColumnConfiguration($column),
            ['header_view_vars' => ArrayUtil::ksort($view->vars)],
        );

        $this->data = $collectedData;
    }

    public function collectColumnValueView(ColumnInterface $column, ColumnValueView $view): void
    {
        $isNestedColumnView = $view->parent->origin !== null;

        if ($isNestedColumnView) {
            return;
        }

        $dataTable = $column->getDataTable();
        $dataTableName = $dataTable->getName();
        $collectedData = $this->getCollectedData();

        $collectedData[$dataTableName]['columns'][$column->getName()]['value_view_vars'] = ArrayUtil::ksort($view->vars);

        $this->data = $collectedData;

        $this->collectValueRow($dataTable, $view->parent);
    }

    public function collectSortingData(DataTableInterface $dataTable, SortingData $data): void
    {
        $dataTableName = $dataTable->getName();
        $collectedData = $this->getCollectedData();

        foreach (array_keys($collectedData[$dataTableName]['columns'] ?? []) as $columnName) {
            unset($collectedData[$dataTableName]['columns'][$columnName]['sort_direction']);
        }

        foreach ($data->getColumns() as $columnSortingData) {
            $columnName = $columnSortingData->getName();
            $hasColumn = $dataTable->hasColumn($columnName);
            $isSorted = $columnSortingData->getDirection() !== null;

            if (!$hasColumn || !$isSorted) {
                continue;
            }

            $collectedData[$dataTableName]['columns'][$columnName]['sort_direction'] =
                $columnSortingData->getDirectionValue();
        }

        $this->data = $collectedData;
    }

    public function collectPaginationData(DataTableInterface $dataTable, PaginationData $data): void
    {
        $dataTableName = $dataTable->getName();
        $collectedData = $this->getCollectedData();

        $collectedData[$dataTableName]['page'] = $data->getPage();
        $collectedData[$dataTableName]['per_page'] = $data->getPerPage();

        $this->data = $collectedData;
    }

    public function collectFilterView(FilterInterface $filter, FilterView $view): void
    {
        $dataTableName = $filter->getDataTable()->getName();
        $collectedData = $this->getCollectedData();

        $collectedData[$dataTableName]['filters'][$filter->getName()] = array_merge(
            $collectedData[$dataTableName]['filters'][$filter->getName()] ?? [],
            $this->dataExtractor->extractFilterConfiguration($filter),
            ['view_vars' => ArrayUtil::ksort($view->vars)],
        );

        $this->data = $collectedData;
    }

    public function collectFiltrationData(DataTableInterface $dataTable, FiltrationData $data): void
    {
        $dataTableName = $dataTable->getName();
        $collectedData = $this->getCollectedData();

        foreach ($data->getFilters() as $filterName => $filterFiltrationData) {
            $hasFilter = $dataTable->hasFilter($filterName);

            if (!$hasFilter) {
                continue;
            }

            $collectedData[$dataTableName]['filters'][$filterName]['data'] = $filterFiltrationData;
            $collectedData[$dataTableName]['filters'][$filterName]['operator_label'] = $filterFiltrationData
                ->getOperator()
                ?->getLabel()
            ;
        }

        $this->data = $collectedData;
    }

    public function collectActionView(ActionInterface $action, ActionView $view): void
    {
        $actionsKey = match ($action->getConfig()->getContext()) {
            ActionContext::Global => 'actions',
            ActionContext::Row => 'row_actions',
            ActionContext::Batch => 'batch_actions',
        };

        $dataTableName = $action->getDataTable()->getName();
        $collectedData = $this->getCollectedData();

        /** @var array<string, array<string, mixed>> $actionsData */
        $actionsData = $collectedData[$dataTableName][$actionsKey] ?? [];
        $actionsData[$action->getName()] ??= $this->dataExtractor->extractActionConfiguration($action);
        $actionsData[$action->getName()]['view_vars'] = ArrayUtil::ksort($view->vars);

        $collectedData[$dataTableName][$actionsKey] = $actionsData;

        $this->data = $collectedData;
    }

    public function collectColumnTemplate(
        string $dataTableName,
        string $columnName,
        string $template,
        array $candidates,
    ): void {
        $collectedData = $this->getCollectedData();
        $columns = $collectedData[$dataTableName]['columns'] ?? [];
        $hasColumn = array_key_exists($columnName, $columns);

        if (!$hasColumn) {
            return;
        }

        $collectedData[$dataTableName]['columns'][$columnName]['resolved_template'] = $template;
        $collectedData[$dataTableName]['columns'][$columnName]['template_candidates'] = $candidates;

        $this->data = $collectedData;
    }

    public function collectColumnTemplateWarning(
        string $dataTableName,
        string $columnName,
        string $message,
        array $fixes,
    ): void {
        $collectedData = $this->getCollectedData();

        $collectedData[$dataTableName]['name'] ??= $dataTableName;
        $collectedData[$dataTableName]['column_template_warnings'][] = [
            'column' => $columnName,
            'message' => $message,
            'fixes' => $fixes,
        ];

        $this->data = $collectedData;
    }

    public function getColumnTemplateWarningCount(): int
    {
        $warningCount = 0;

        /** @var array<string, mixed>|Data $dataTableData */
        foreach ($this->data as $dataTableData) {
            /** @var array<mixed>|Data $warnings */
            $warnings = $dataTableData['column_template_warnings'] ?? [];
            $warningCount += count($warnings);
        }

        return $warningCount;
    }

    public function getData(): array|Data
    {
        return $this->data;
    }

    /**
     * @return CollectedData
     */
    private function getCollectedData(): array
    {
        if ($this->data instanceof Data) {
            throw new LogicException('Data table data cannot be collected after the collector has been serialized.');
        }

        /** @var CollectedData */
        return $this->data;
    }

    private function collectValueRow(DataTableInterface $dataTable, ValueRowView $view): void
    {
        $dataTableName = $dataTable->getName();
        $collectedData = $this->getCollectedData();
        $valueRows = $collectedData[$dataTableName]['value_rows'] ?? [];

        if (array_key_exists($view->index, $valueRows)) {
            return;
        }

        $valueRows[$view->index] = $view->data;
        $collectedData[$dataTableName]['value_rows'] = $valueRows;

        if (!$dataTable->getConfig()->isPaginationEnabled()) {
            $collectedData[$dataTableName]['total_count'] = count($valueRows);
        }

        $this->data = $collectedData;
    }

    private function getTotalCount(DataTableInterface $dataTable, DataTableView $view): ?int
    {
        $isPaginationEnabled = $dataTable->getConfig()->isPaginationEnabled();

        if ($isPaginationEnabled) {
            /** @var PaginationView|null $paginationView */
            $paginationView = $view->vars['pagination'] ?? null;

            /** @var int|null */
            return $paginationView?->vars['total_item_count'];
        }

        $isDeferred = $dataTable->isDeferred();

        return $isDeferred ? null : 0;
    }
}
