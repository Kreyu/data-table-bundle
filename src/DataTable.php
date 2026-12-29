<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

use Kreyu\Bundle\DataTableBundle\Action\ActionContext;
use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\Type\ActionType;
use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\ActionsColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\CheckboxColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\ColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\ColumnTypeInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableBatchEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Event\DataTableExportEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableExportProgressEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableFiltrationEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTablePaginationEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTablePersonalizationEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTablePostExportEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableSortingEvent;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Exception\OutOfBoundsException;
use Kreyu\Bundle\DataTableBundle\Exception\RuntimeException;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportData;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportStrategy;
use Kreyu\Bundle\DataTableBundle\Exporter\Form\Type\ExportDataType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ExporterType;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Filter\Form\Type\FiltrationDataType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterType;
use Kreyu\Bundle\DataTableBundle\Pagination\CurrentPageOutOfRangeException;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationContext;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationFactory;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceContext;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectNotFoundException;
use Kreyu\Bundle\DataTableBundle\Personalization\Form\Type\PersonalizationDataType;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationData;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Query\ResultSetInterface;
use Kreyu\Bundle\DataTableBundle\Query\SelectionScopeProviderInterface;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Util\RewindableGeneratorIterator;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;

/**
 * @template TData = mixed
 *
 * @implements DataTableInterface<TData>
 */
class DataTable implements DataTableInterface
{
    private const GROUP_BY_SORTING_COLUMN_NAME = '__group_by';

    /**
     * @var array<string, ColumnInterface>
     */
    private array $columns = [];

    /**
     * @var array<string, FilterInterface>
     */
    private array $filters = [];

    /**
     * @var array<string, ActionInterface>
     */
    private array $actions = [];

    /**
     * @var array<string, ActionInterface>
     */
    private array $batchActions = [];

    /**
     * @var array<string, ActionInterface>
     */
    private array $rowActions = [];

    /**
     * @var array<string, ExporterInterface>
     */
    private array $exporters = [];

    private ?SortingData $sortingData = null;

    private ?PaginationData $paginationData = null;

    private ?FiltrationData $filtrationData = null;

    private ?FormInterface $filtrationForm = null;

    private ?PersonalizationData $personalizationData = null;

    private ?ExportData $exportData = null;

    private ?string $columnVisibilityGroup = null;

    private ?PaginationInterface $pagination = null;

    /**
     * @var array<string, ColumnInterface>
     */
    private array $automaticColumns = [];

    /**
     * @var ProxyQueryInterface<TData>|null
     */
    private ?ProxyQueryInterface $unfilteredQuery = null;

    /**
     * @var ResultSetInterface<TData>|null
     */
    private ?ResultSetInterface $resultSet = null;

    /**
     * @invariant Copied after the PRE_FILTER listeners and before the filters, which must not change the scope.
     */
    private ?SelectionScopeProviderInterface $selectionScopeProvider = null;

    private bool $preInitialized = false;
    private bool $initialized = false;
    private ?string $turboFrameId = null;

    /**
     * @param ProxyQueryInterface<TData> $query
     */
    public function __construct(
        private ProxyQueryInterface $query,
        private DataTableConfigInterface $config,
        private readonly bool $autoAddingActionsColumn = false,
        private readonly bool $autoAddingBatchCheckboxColumn = false,
    ) {}

    public function __clone(): void
    {
        $this->config = clone $this->config;
        $this->query = clone $this->query;

        if ($this->unfilteredQuery !== null) {
            $this->unfilteredQuery = clone $this->unfilteredQuery;
        }
    }

    public function initialize(): void
    {
        if ($this->initialized) {
            return;
        }

        $this->preInitialize();

        if (null === $this->paginationData && ($paginationData = $this->getInitialPaginationData())) {
            $this->paginate($paginationData, false);
        }

        $this->applyInitialSorting();

        if (null === $this->filtrationData && ($filtrationData = $this->getInitialFiltrationData())) {
            $this->applyFiltration($filtrationData, false);
        }

        if (null === $this->personalizationData && ($personalizationData = $this->getInitialPersonalizationData())) {
            $this->personalize($personalizationData, false);
        }

        $this->initialized = true;

        $this->dispatch(DataTableEvents::POST_INITIALIZE, new DataTableEvent($this));
    }

    public function getName(): string
    {
        return $this->config->getName();
    }

    public function getQuery(): ProxyQueryInterface
    {
        return $this->query;
    }

    public function getConfig(): DataTableConfigInterface
    {
        return $this->config;
    }

    public function getColumns(): array
    {
        uasort($this->columns, function (ColumnInterface $columnA, ColumnInterface $columnB): int {
            $priorityA = $columnA->getConfig()->getPriority();
            $priorityB = $columnB->getConfig()->getPriority();

            if ($this->getConfig()->isPersonalizationEnabled()) {
                if ($columnA->getConfig()->isPersonalizable()) {
                    $priorityA = $this->personalizationData?->getColumn($columnA)?->getPriority() ?? $priorityA;
                }

                if ($columnB->getConfig()->isPersonalizable()) {
                    $priorityB = $this->personalizationData?->getColumn($columnB)?->getPriority() ?? $priorityB;
                }
            }

            return $priorityB <=> $priorityA;
        });

        return $this->columns;
    }

    public function getVisibleColumns(): array
    {
        return array_filter($this->getColumns(), $this->isColumnVisible(...));
    }

    public function getHiddenColumns(): array
    {
        return array_filter(
            $this->getColumns(),
            fn (ColumnInterface $column): bool => !$this->isColumnVisible($column),
        );
    }

    public function getExportableColumns(): array
    {
        $columns = array_filter($this->columns, $this->isColumnExportable(...));

        uasort(
            $columns,
            fn (ColumnInterface $columnA, ColumnInterface $columnB): int => (
                $this->getColumnExportPriority($columnB) <=> $this->getColumnExportPriority($columnA)
            ),
        );

        return $columns;
    }

    public function getColumn(string $name): ColumnInterface
    {
        if (array_key_exists($name, $this->columns)) {
            return $this->columns[$name];
        }

        throw new OutOfBoundsException(sprintf('Column "%s" does not exist.', $name));
    }

    public function hasColumn(string $name): bool
    {
        return array_key_exists($name, $this->columns);
    }

    public function addColumn(
        ColumnInterface|string $column,
        string $type = ColumnType::class,
        array $options = [],
    ): static {
        if (is_string($column)) {
            $column = $this->config
                ->getColumnFactory()
                ->createNamedBuilder($column, $type, $options)
                ->getColumn()
            ;
        }

        $columnVisibilityGroups = $this->getColumnVisibilityGroupsOfColumn($column);

        foreach ($columnVisibilityGroups as $columnVisibilityGroup) {
            $this->assertColumnVisibilityGroupDefined($columnVisibilityGroup);
        }

        $this->columns[$column->getName()] = $column;

        $column->setDataTable($this);

        return $this;
    }

    public function removeColumn(string $name): static
    {
        unset($this->columns[$name]);

        return $this;
    }

    public function getFilters(): array
    {
        return $this->filters;
    }

    public function getFilter(string $name): FilterInterface
    {
        if (array_key_exists($name, $this->filters)) {
            return $this->filters[$name];
        }

        throw new OutOfBoundsException(sprintf('Filter "%s" does not exist.', $name));
    }

    public function hasFilter(string $name): bool
    {
        return array_key_exists($name, $this->filters);
    }

    public function addFilter(
        FilterInterface|string $filter,
        string $type = FilterType::class,
        array $options = [],
    ): static {
        if (is_string($filter)) {
            $filter = $this->config
                ->getFilterFactory()
                ->createNamedBuilder($filter, $type, $options)
                ->getFilter()
            ;
        }

        $this->filters[$filter->getName()] = $filter;

        $filter->setDataTable($this);

        return $this;
    }

    public function removeFilter(string $name): static
    {
        unset($this->filters[$name]);

        return $this;
    }

    public function getActions(): array
    {
        return $this->actions;
    }

    public function getAction(string $name): ActionInterface
    {
        if (array_key_exists($name, $this->actions)) {
            return $this->actions[$name];
        }

        throw new OutOfBoundsException(sprintf('Action "%s" does not exist.', $name));
    }

    public function hasAction(string $name): bool
    {
        return array_key_exists($name, $this->actions);
    }

    public function addAction(
        ActionInterface|string $action,
        string $type = ActionType::class,
        array $options = [],
    ): static {
        if (is_string($action)) {
            $builder = $this->config->getActionFactory()->createNamedBuilder($action, $type, $options);
            $builder->setContext(ActionContext::Global);

            $action = $builder->getAction();
        }

        $this->actions[$action->getName()] = $action;

        $action->setDataTable($this);

        return $this;
    }

    public function removeAction(string $name): static
    {
        unset($this->actions[$name]);

        return $this;
    }

    public function getBatchActions(): array
    {
        return $this->batchActions;
    }

    public function getBatchAction(string $name): ActionInterface
    {
        if (array_key_exists($name, $this->batchActions)) {
            return $this->batchActions[$name];
        }

        throw new OutOfBoundsException(sprintf('Batch action "%s" does not exist.', $name));
    }

    public function hasBatchAction(string $name): bool
    {
        return array_key_exists($name, $this->batchActions);
    }

    public function addBatchAction(
        ActionInterface|string $action,
        string $type = ActionType::class,
        array $options = [],
    ): static {
        if (is_string($action)) {
            $builder = $this->config->getActionFactory()->createNamedBuilder($action, $type, $options);
            $builder->setContext(ActionContext::Batch);

            $action = $builder->getAction();
        }

        $this->batchActions[$action->getName()] = $action;

        $action->setDataTable($this);

        $this->refreshAutomaticBatchCheckboxColumn();

        return $this;
    }

    public function removeBatchAction(string $name): static
    {
        unset($this->batchActions[$name]);

        $this->refreshAutomaticBatchCheckboxColumn();

        return $this;
    }

    public function getRowActions(): array
    {
        return $this->rowActions;
    }

    public function getRowAction(string $name): ActionInterface
    {
        if (array_key_exists($name, $this->rowActions)) {
            return $this->rowActions[$name];
        }

        throw new OutOfBoundsException(sprintf('Row action "%s" does not exist.', $name));
    }

    public function hasRowAction(string $name): bool
    {
        return array_key_exists($name, $this->rowActions);
    }

    public function addRowAction(
        ActionInterface|string $action,
        string $type = ActionType::class,
        array $options = [],
    ): static {
        if (is_string($action)) {
            $builder = $this->config->getActionFactory()->createNamedBuilder($action, $type, $options);
            $builder->setContext(ActionContext::Row);

            $action = $builder->getAction();
        }

        $this->rowActions[$action->getName()] = $action;

        $action->setDataTable($this);

        $this->refreshAutomaticActionsColumn();

        return $this;
    }

    public function removeRowAction(string $name): static
    {
        unset($this->rowActions[$name]);

        $this->refreshAutomaticActionsColumn();

        return $this;
    }

    public function getExporters(): array
    {
        return $this->exporters;
    }

    public function getExporter(string $name): ExporterInterface
    {
        if (array_key_exists($name, $this->exporters)) {
            return $this->exporters[$name];
        }

        throw new OutOfBoundsException(sprintf('Exporter "%s" does not exist.', $name));
    }

    public function hasExporter(string $name): bool
    {
        return array_key_exists($name, $this->exporters);
    }

    public function addExporter(
        ExporterInterface|string $exporter,
        string $type = ExporterType::class,
        array $options = [],
    ): static {
        if (is_string($exporter)) {
            $exporter = $this->config
                ->getExporterFactory()
                ->createNamedBuilder($exporter, $type, $options)
                ->getExporter()
            ;
        }

        $this->exporters[$exporter->getName()] = $exporter;

        $exporter->setDataTable($this);

        return $this;
    }

    public function removeExporter(string $name): static
    {
        unset($this->exporters[$name]);

        return $this;
    }

    public function paginate(PaginationData $data, bool $persistence = true): void
    {
        if (!$this->config->isPaginationEnabled()) {
            return;
        }

        $this->dispatch(DataTableEvents::PRE_PAGINATE, $event = new DataTablePaginationEvent($this, $data));

        $data = $event->getPaginationData();
        $data->setKeyset($this->config->getKeyset());
        $data->setWithoutCount($this->isCountSkipped());

        $this->query->paginate($data);
        $this->unfilteredQuery?->paginate($data);

        if ($persistence && $this->config->isPaginationPersistenceEnabled()) {
            $persistedData = clone $data;
            $persistedData->setCursor(null);

            $this->setPersistenceData(PersistenceContext::Pagination, $persistedData);
        }

        $this->setPaginationData($data);
        $this->resetPagination();

        $this->dispatch(DataTableEvents::POST_PAGINATE, new DataTablePaginationEvent($this, $data));
    }

    public function sort(SortingData $data, bool $persistence = true): void
    {
        if (!$this->config->isSortingEnabled()) {
            return;
        }

        $this->dispatch(DataTableEvents::PRE_SORT, $event = new DataTableSortingEvent($this, $data));

        $data = $event->getSortingData();

        $columns = $this->getColumns();
        $hasRequestedColumns = $data->getColumns() !== [];

        $data->removeRedundantColumns($columns);

        $hasSortableColumns = $data->getColumns() !== [];

        if ($hasRequestedColumns && !$hasSortableColumns) {
            return;
        }

        $data->ensureValidPropertyPaths($columns);

        $querySortingData = $this->createQuerySortingData($data);

        $this->query->sort($querySortingData);
        $this->unfilteredQuery?->sort($querySortingData);

        if ($persistence && $this->config->isSortingPersistenceEnabled()) {
            $this->setPersistenceData(PersistenceContext::Sorting, $data);
        }

        $this->setSortingData($data);
        $this->resetPagination();

        $this->dispatch(DataTableEvents::POST_SORT, new DataTableSortingEvent($this, $data));
    }

    public function filter(FiltrationData $data, bool $persistence = true): void
    {
        $this->filtrationForm = null;

        $this->applyFiltration($data, $persistence);
    }

    public function personalize(PersonalizationData $data, bool $persistence = true): void
    {
        if (!$this->config->isPersonalizationEnabled()) {
            return;
        }

        $this->dispatch(DataTableEvents::PRE_PERSONALIZE, $event = new DataTablePersonalizationEvent($this, $data));

        $data = $event->getPersonalizationData();

        $columns = $this->getColumns();

        $data->addMissingColumns($columns);
        $data->removeRedundantColumns($columns);

        if ($persistence && $this->config->isPersonalizationPersistenceEnabled()) {
            $this->setPersistenceData(PersistenceContext::Personalization, $data);
        }

        $this->setPersonalizationData($data);

        $this->dispatch(DataTableEvents::POST_PERSONALIZE, new DataTablePersonalizationEvent($this, $data));
    }

    public function export(?ExportData $data = null): ExportFile
    {
        if (!$this->config->isExportingEnabled()) {
            throw new RuntimeException('The data table has exporting feature disabled.');
        }

        $columnsWithExport = array_filter(
            $this->columns,
            static fn (ColumnInterface $column): bool => $column->getConfig()->isExportable(),
        );

        if ($columnsWithExport === []) {
            throw new LogicException(sprintf(
                'The data table "%s" has no column to export. Set "export" to true on the columns to export.',
                $this->getName(),
            ));
        }

        $dataTable = clone $this;

        $data = clone (
            $data ?? $this->exportData ?? $this->config->getDefaultExportData() ?? ExportData::fromDataTable($this)
        );

        $this->dispatch(DataTableEvents::PRE_EXPORT, $event = new DataTableExportEvent($dataTable, $data));

        $data = $event->getExportData();

        if (ExportStrategy::IncludeAll === $data->strategy) {
            $dataTable->paginate(new PaginationData(page: 1, perPage: null), persistence: false);
        }

        if (!$data->includePersonalization) {
            $dataTable->personalizationData = PersonalizationData::fromDataTable($dataTable);
        }

        $exporter = clone $this->getExportExporter($data->exporter);
        $exporter->setDataTable($dataTable);
        $filename = $data->filename ?? $this->getName();

        $view = $dataTable->createExportView();
        $hasProgressListeners = $this->config->getEventDispatcher()->hasListeners(DataTableEvents::EXPORT_PROGRESS);

        if ($hasProgressListeners) {
            $valueRows = $view->valueRows;
            $view->valueRows = new RowIterator(
                static fn (): \Generator => $dataTable->iterateWithExportProgress($valueRows, $data),
            );
        }

        $exportFile = $exporter->export($view, $filename);

        $this->dispatch(
            DataTableEvents::POST_EXPORT,
            $event = new DataTablePostExportEvent($dataTable, $data, $exportFile),
        );

        return $event->getExportFile();
    }

    public function getItems(): iterable
    {
        $isBeyondLastPage = $this->isBeyondLastPage();

        if ($isBeyondLastPage) {
            $this->getPagination();
        }

        $resultSet = $this->getResultSet();

        return new RewindableGeneratorIterator(fn (): \Generator => $this->getBatchedItems($resultSet));
    }

    public function getPagination(): PaginationInterface
    {
        if (!$this->config->isPaginationEnabled()) {
            throw new RuntimeException('The data table has pagination feature disabled.');
        }

        return $this->pagination ??= $this->createPagination();
    }

    private function refreshAutomaticActionsColumn(): void
    {
        if (!$this->autoAddingActionsColumn) {
            return;
        }

        $this->refreshAutomaticColumn(
            DataTableBuilderInterface::ACTIONS_COLUMN_NAME,
            ActionsColumnType::class,
            ['actions' => $this->rowActions],
            $this->rowActions !== [],
        );
    }

    private function refreshAutomaticBatchCheckboxColumn(): void
    {
        if (!$this->autoAddingBatchCheckboxColumn) {
            return;
        }

        $this->refreshAutomaticColumn(
            DataTableBuilderInterface::BATCH_CHECKBOX_COLUMN_NAME,
            CheckboxColumnType::class,
            ['priority' => DataTableBuilderInterface::BATCH_CHECKBOX_COLUMN_PRIORITY],
            $this->batchActions !== [],
        );
    }

    /**
     * @param class-string<ColumnTypeInterface> $type
     * @param array<string, mixed>              $options
     */
    private function refreshAutomaticColumn(string $name, string $type, array $options, bool $isNeeded): void
    {
        $currentColumn = $this->columns[$name] ?? null;
        $automaticColumn = $this->automaticColumns[$name] ?? null;

        if ($currentColumn !== $automaticColumn) {
            return;
        }

        if (!$isNeeded) {
            $this->removeColumn($name);
            unset($this->automaticColumns[$name]);

            return;
        }

        $this->addColumn($name, $type, $options);
        $this->automaticColumns[$name] = $this->columns[$name];
    }

    private function isBeyondLastPage(): bool
    {
        if (!$this->config->isPaginationEnabled()) {
            return false;
        }

        $isFirstPage = ($this->paginationData?->getPage() ?? 1) <= 1;
        $isLimited = $this->paginationData?->getPerPage() !== null;

        if ($isFirstPage || !$isLimited) {
            return false;
        }

        return $this->getResultSet()->getCurrentPageItemCount() === 0;
    }

    /**
     * @return ResultSetInterface<TData>
     */
    private function getResultSet(): ResultSetInterface
    {
        return $this->resultSet ??= $this->query->getResult();
    }

    /**
     * @param ResultSetInterface<TData> $resultSet
     *
     * @return \Generator<mixed, TData>
     */
    private function getBatchedItems(ResultSetInterface $resultSet): \Generator
    {
        foreach ($resultSet->getBatches() as $items) {
            $this->dispatch(DataTableEvents::PRE_BATCH, new DataTableBatchEvent($this, $items));

            yield from $items;

            $this->dispatch(DataTableEvents::POST_BATCH, new DataTableBatchEvent($this, $items));
        }
    }

    /**
     * @param iterable<ValueRowView<TData>> $valueRows
     *
     * @return \Generator<int, ValueRowView<TData>>
     */
    private function iterateWithExportProgress(iterable $valueRows, ExportData $exportData): \Generator
    {
        $exportedItemCount = 0;

        foreach ($valueRows as $valueRow) {
            yield $valueRow;

            ++$exportedItemCount;
            $totalItemCount = $this->getResultSet()->getCurrentPageItemCount();

            $this->dispatch(
                DataTableEvents::EXPORT_PROGRESS,
                new DataTableExportProgressEvent($this, $exportData, $exportedItemCount, $totalItemCount),
            );
        }
    }

    private function createPagination(): PaginationInterface
    {
        $resultSet = $this->getResultSet();
        $currentPageItemCount = $resultSet->getCurrentPageItemCount();
        $hasNextPage = $resultSet->hasNextPage();
        $isNextPageKnown = $hasNextPage !== null;
        $isCountSkipped = $isNextPageKnown && $this->isCountSkipped();
        $totalItemCount = $isCountSkipped ? null : $resultSet->getTotalItemCount();

        if ($currentPageItemCount === null) {
            throw new RuntimeException('The result set must provide the current page item count to paginate.');
        }

        $isTotalMissing = !$isCountSkipped && $totalItemCount === null;

        if ($isTotalMissing) {
            throw new RuntimeException('The result set must provide the total item count to paginate.');
        }

        /** @var int $visiblePagesRange */
        $visiblePagesRange = $this->config->getOption('page_visible_range', 3);

        $factory = $this->config->getPaginationFactory() ?? new PaginationFactory();

        try {
            return $factory->create(new PaginationContext(
                currentPageNumber: $this->paginationData?->getPage() ?? 1,
                currentPageItemCount: $currentPageItemCount,
                totalItemCount: $totalItemCount,
                itemNumberPerPage: $this->paginationData?->getPerPage(),
                visiblePagesRange: $visiblePagesRange,
                nextPageCursor: $resultSet->getNextCursor(),
                previousPageCursor: $resultSet->getPreviousCursor(),
                hasNextPage: $hasNextPage,
            ));
        } catch (CurrentPageOutOfRangeException) {
            $this->paginationData ??= new PaginationData();
            $this->paginationData->setPage(1);
            $this->paginationData->setCursor(null);

            $this->resultSet = null;

            $this->paginate($this->paginationData, false);

            return $this->createPagination();
        }
    }

    public function getSortingData(): ?SortingData
    {
        return $this->sortingData;
    }

    public function setSortingData(?SortingData $sortingData): static
    {
        $this->sortingData = $sortingData;

        return $this;
    }

    public function getPaginationData(): ?PaginationData
    {
        return $this->paginationData;
    }

    public function setPaginationData(?PaginationData $paginationData): static
    {
        $this->paginationData = $paginationData;

        return $this;
    }

    public function getFiltrationData(): ?FiltrationData
    {
        return $this->filtrationData;
    }

    public function setFiltrationData(?FiltrationData $filtrationData): static
    {
        $this->filtrationData = $filtrationData;
        $this->filtrationForm = null;

        return $this;
    }

    public function getFiltrationForm(): ?FormInterface
    {
        return $this->filtrationForm;
    }

    public function setFiltrationForm(?FormInterface $filtrationForm): static
    {
        $this->filtrationForm = $filtrationForm;

        return $this;
    }

    public function getPersonalizationData(): ?PersonalizationData
    {
        return $this->personalizationData;
    }

    public function setPersonalizationData(?PersonalizationData $personalizationData): static
    {
        $this->personalizationData = $personalizationData;

        return $this;
    }

    public function getColumnVisibilityGroup(): ?string
    {
        return $this->columnVisibilityGroup ?? array_key_first($this->config->getColumnVisibilityGroups());
    }

    public function setColumnVisibilityGroup(?string $columnVisibilityGroup): static
    {
        if ($columnVisibilityGroup !== null) {
            $this->assertColumnVisibilityGroupDefined($columnVisibilityGroup);
        }

        $this->columnVisibilityGroup = $columnVisibilityGroup;

        return $this;
    }

    public function getExportData(): ?ExportData
    {
        return $this->exportData;
    }

    public function setExportData(?ExportData $exportData): static
    {
        $this->exportData = $exportData;

        return $this;
    }

    public function createFiltrationFormBuilder(): FormBuilderInterface
    {
        if (!$this->config->isFiltrationEnabled()) {
            throw new RuntimeException('The data table has filtration feature disabled.');
        }

        return $this->config->getFiltrationFormFactory()->createNamedBuilder(
            name: $this->config->getFiltrationParameterName(),
            type: FiltrationDataType::class,
            options: [
                'data_table' => $this,
            ],
        );
    }

    public function createPersonalizationFormBuilder(?DataTableView $view = null): FormBuilderInterface
    {
        if (!$this->config->isPersonalizationEnabled()) {
            throw new RuntimeException('The data table has personalization feature disabled.');
        }

        if (null === ($formFactory = $this->config->getPersonalizationFormFactory())) {
            throw new RuntimeException('The data table has no configured personalization form factory.');
        }

        return $formFactory->createNamedBuilder(
            name: $this->config->getPersonalizationParameterName(),
            type: PersonalizationDataType::class,
            options: [
                'data_table_view' => $view,
            ],
        );
    }

    public function createExportFormBuilder(?DataTableView $view = null): FormBuilderInterface
    {
        if (!$this->config->isExportingEnabled()) {
            throw new RuntimeException('The data table has export feature disabled.');
        }

        if (null === ($formFactory = $this->config->getExportFormFactory())) {
            throw new RuntimeException('The data table has no configured export form factory.');
        }

        $data = clone ($this->config->getDefaultExportData() ?? ExportData::fromDataTable($this));
        $data->filename ??= $this->getName();

        return $formFactory->createNamedBuilder(
            name: $this->config->getExportParameterName(),
            type: ExportDataType::class,
            data: $data,
            options: [
                'exporters' => $this->getExporters(),
            ],
        );
    }

    public function isExporting(): bool
    {
        return null !== $this->exportData;
    }

    public function hasActiveFilters(): bool
    {
        return (bool) $this->filtrationData?->hasActiveFilters();
    }

    public function handleRequest(mixed $request): void
    {
        if (null === ($requestHandler = $this->config->getRequestHandler())) {
            throw new RuntimeException(
                'You cannot use "handleRequest()" on a data table without a request handler.',
            );
        }

        $requestHandler->handle($this, $request);
    }

    public function createView(): DataTableView
    {
        if (!$this->initialized) {
            $this->initialize();
        }

        $type = $this->config->getType();
        $options = $this->config->getOptions();

        $view = $type->createView($this);

        $type->buildView($view, $this, $options);

        return $view;
    }

    public function createExportView(): DataTableView
    {
        if (!$this->initialized) {
            $this->initialize();
        }

        $type = $this->config->getType();
        $options = $this->config->getOptions();

        $view = $type->createExportView($this);

        $type->buildExportView($view, $this, $options);

        return $view;
    }

    public function setTurboFrameId(?string $turboFrameId): static
    {
        $this->turboFrameId = $turboFrameId;

        return $this;
    }

    public function getTurboFrameId(): string
    {
        return 'kreyu_data_table_'.$this->getName();
    }

    public function isRequestFromTurboFrame(): bool
    {
        return $this->turboFrameId === $this->getTurboFrameId();
    }

    public function isDeferred(): bool
    {
        $async = $this->config->isAsync();
        $requestFromTurboFrame = $this->isRequestFromTurboFrame();

        return $async && !$requestFromTurboFrame;
    }

    public function getBatchSelectionScope(): ?string
    {
        $provider = $this->selectionScopeProvider ?? $this->query;

        return $provider instanceof SelectionScopeProviderInterface ? $provider->getSelectionScope() : null;
    }

    /**
     * @invariant Runs before the first filtering, so query changes made by its listeners stay in every filtering.
     */
    private function preInitialize(): void
    {
        if ($this->preInitialized) {
            return;
        }

        $this->preInitialized = true;

        $this->dispatch(DataTableEvents::PRE_INITIALIZE, new DataTableEvent($this));
    }

    private function applyFiltration(FiltrationData $data, bool $persistence): void
    {
        if (!$this->config->isFiltrationEnabled()) {
            return;
        }

        $this->preInitialize();
        $this->restoreUnfilteredQuery();

        $this->dispatch(DataTableEvents::PRE_FILTER, $event = new DataTableFiltrationEvent($this, $data));

        $this->copySelectionScopeProvider();

        $data = $event->getFiltrationData();

        $filters = $this->getFilters();

        $data->appendMissingFilters($filters);
        $data->removeRedundantFilters($filters);

        $this->handleFilters($data);

        if ($persistence && $this->config->isFiltrationPersistenceEnabled()) {
            $this->setPersistenceData(PersistenceContext::Filtration, $data);
        }

        $this->filtrationData = $data;
        $this->resetPagination();

        $this->dispatch(DataTableEvents::POST_FILTER, new DataTableFiltrationEvent($this, $data));
    }

    private function restoreUnfilteredQuery(): void
    {
        $this->unfilteredQuery ??= clone $this->query;
        $this->query = clone $this->unfilteredQuery;
    }

    private function copySelectionScopeProvider(): void
    {
        $query = $this->query;

        $this->selectionScopeProvider = $query instanceof SelectionScopeProviderInterface ? clone $query : null;
    }

    private function handleFilters(FiltrationData $data): void
    {
        foreach ($this->getFilters() as $filter) {
            $filterData = $data->getFilterData($filter->getName());

            if ($filterData && $filterData->hasValue()) {
                $filter->handle($this->query, $filterData);
            }
        }
    }

    private function dispatch(string $eventName, DataTableEvent $event): void
    {
        $dispatcher = $this->config->getEventDispatcher();

        if ($dispatcher->hasListeners($eventName)) {
            $dispatcher->dispatch($event, $eventName);
        }
    }

    /**
     * @param array{visible?: bool|null, personalizable?: bool|null, priority?: int|null} $exportOptions
     */
    private function isColumnVisible(ColumnInterface $column, array $exportOptions = []): bool
    {
        $visible = $exportOptions['visible'] ?? $column->getConfig()->isVisible();
        $personalizable = $exportOptions['personalizable'] ?? $column->getConfig()->isPersonalizable();
        $personalized = $personalizable && $this->config->isPersonalizationEnabled();

        if ($personalized) {
            $visible = $this->personalizationData?->getColumn($column)?->isVisible() ?? $visible;
        }

        if (!$visible) {
            return false;
        }

        $columnVisibilityGroups = $this->getColumnVisibilityGroupsOfColumn($column);

        if ($columnVisibilityGroups === []) {
            return true;
        }

        return in_array($this->getColumnVisibilityGroup(), $columnVisibilityGroups, strict: true);
    }

    private function isColumnExportable(ColumnInterface $column): bool
    {
        $isExportable = $column->getConfig()->isExportable();

        if (!$isExportable) {
            return false;
        }

        return $this->isColumnVisible($column, $this->getColumnExportOptions($column));
    }

    private function getColumnExportPriority(ColumnInterface $column): int
    {
        $exportOptions = $this->getColumnExportOptions($column);
        $priority = $exportOptions['priority'] ?? $column->getConfig()->getPriority();
        $personalizable = $exportOptions['personalizable'] ?? $column->getConfig()->isPersonalizable();
        $personalized = $personalizable && $this->config->isPersonalizationEnabled();

        if (!$personalized) {
            return $priority;
        }

        return $this->personalizationData?->getColumn($column)?->getPriority() ?? $priority;
    }

    /**
     * @return array{visible?: bool|null, personalizable?: bool|null, priority?: int|null}
     */
    private function getColumnExportOptions(ColumnInterface $column): array
    {
        /** @var bool|array<array-key, mixed> $export */
        $export = $column->getConfig()->getOption('export');

        if (!is_array($export)) {
            return [];
        }

        $export += ['visible' => null, 'personalizable' => null, 'priority' => null];

        return [
            'visible' => is_bool($export['visible']) ? $export['visible'] : null,
            'personalizable' => is_bool($export['personalizable']) ? $export['personalizable'] : null,
            'priority' => is_int($export['priority']) ? $export['priority'] : null,
        ];
    }

    private function getExportExporter(?string $exporterName): ExporterInterface
    {
        if ($exporterName !== null) {
            return $this->getExporter($exporterName);
        }

        $firstExporterName = array_key_first($this->exporters);

        if ($firstExporterName === null) {
            throw new RuntimeException('The data table has no exporters.');
        }

        return $this->exporters[$firstExporterName];
    }

    /**
     * @return list<string>
     */
    private function getColumnVisibilityGroupsOfColumn(ColumnInterface $column): array
    {
        /** @var list<string> */
        return $column->getConfig()->getOption('column_visibility_groups', []);
    }

    private function assertColumnVisibilityGroupDefined(string $columnVisibilityGroup): void
    {
        $columnVisibilityGroups = $this->config->getColumnVisibilityGroups();

        if (array_key_exists($columnVisibilityGroup, $columnVisibilityGroups)) {
            return;
        }

        throw new InvalidArgumentException(sprintf(
            'The column visibility group "%s" does not exist. Defined groups: "%s".',
            $columnVisibilityGroup,
            implode('", "', array_keys($columnVisibilityGroups)),
        ));
    }

    private function resetPagination(): void
    {
        $this->pagination = null;
        $this->resultSet = null;
    }

    private function isCountSkipped(): bool
    {
        $isKeysetEnabled = $this->config->getKeyset() !== false;

        return $isKeysetEnabled && $this->config->isKeysetWithoutCount();
    }

    private function getInitialPaginationData(): ?PaginationData
    {
        if (!$this->config->isPaginationEnabled()) {
            return null;
        }

        $data = null;

        if ($this->config->isPaginationPersistenceEnabled()) {
            $data = $this->getPersistenceData(PersistenceContext::Pagination, PaginationData::class);
        }

        return $data ?? $this->config->getDefaultPaginationData() ?? new PaginationData();
    }

    private function applyInitialSorting(): void
    {
        foreach ($this->getInitialSortingCandidates() as $sortingData) {
            if ($this->sortingData !== null) {
                return;
            }

            $this->sort($sortingData, false);
        }
    }

    /**
     * @return list<SortingData>
     */
    private function getInitialSortingCandidates(): array
    {
        $isSortingNeeded = $this->config->isSortingEnabled() && $this->sortingData === null;

        if (!$isSortingNeeded) {
            return [];
        }

        $persistedData = null;

        if ($this->config->isSortingPersistenceEnabled()) {
            $persistedData = $this->getPersistenceData(PersistenceContext::Sorting, SortingData::class);
        }

        $defaultData = $this->config->getDefaultSortingData();
        $groupData = $this->getGroupSortingData();
        $candidates = array_filter([$persistedData, $defaultData, $groupData]);

        return array_values($candidates);
    }

    private function getGroupSortingData(): ?SortingData
    {
        $groupBy = $this->config->getGroupBy();
        $isPropertyPath = is_string($groupBy);

        if (!$isPropertyPath) {
            return null;
        }

        return new SortingData();
    }

    private function createQuerySortingData(SortingData $data): SortingData
    {
        $groupBy = $this->config->getGroupBy();
        $isPropertyPath = is_string($groupBy);

        if (!$isPropertyPath) {
            return $data;
        }

        $groupDirection = \SortDirection::Ascending;
        $groupPath = strtr($groupBy, ['?' => '']);

        foreach ($data->getColumns() as $sortingColumn) {
            $propertyPath = strtr((string) $sortingColumn->getPropertyPath(), ['?' => '']);
            $direction = $sortingColumn->getDirection();
            $isGroupColumn = $propertyPath === $groupPath;
            $isCleared = $direction === null;

            if ($isGroupColumn && !$isCleared) {
                $groupDirection = $direction;
            }
        }

        $groupSortingColumn = new SortingColumnData(self::GROUP_BY_SORTING_COLUMN_NAME, $groupDirection, $groupBy);

        return new SortingData([$groupSortingColumn, ...$data->getColumns()]);
    }

    private function getInitialFiltrationData(): ?FiltrationData
    {
        if (!$this->config->isFiltrationEnabled()) {
            return null;
        }

        $data = null;

        if ($this->config->isFiltrationPersistenceEnabled()) {
            $data = $this->getPersistenceData(PersistenceContext::Filtration, FiltrationData::class);
        }

        $data ??= $this->config->getDefaultFiltrationData();
        $data ??= FiltrationData::fromDataTable($this);

        $data->appendMissingFilters($this->getFilters());

        return $data;
    }

    private function getInitialPersonalizationData(): ?PersonalizationData
    {
        if (!$this->config->isPersonalizationEnabled()) {
            return null;
        }

        $data = null;

        if ($this->config->isPersonalizationPersistenceEnabled()) {
            $data = $this->getPersistenceData(PersistenceContext::Personalization, PersonalizationData::class);
        }

        return $data ?? $this->config->getDefaultPersonalizationData() ?? PersonalizationData::fromDataTable($this);
    }

    private function isPersistenceEnabled(PersistenceContext $context): bool
    {
        return match ($context) {
            PersistenceContext::Sorting => $this->config->isSortingPersistenceEnabled(),
            PersistenceContext::Pagination => $this->config->isPaginationPersistenceEnabled(),
            PersistenceContext::Filtration => $this->config->isFiltrationPersistenceEnabled(),
            PersistenceContext::Personalization => $this->config->isPersonalizationPersistenceEnabled(),
        };
    }

    private function ensurePersistenceEnabled(PersistenceContext $context): void
    {
        $isPersistenceEnabled = $this->isPersistenceEnabled($context);

        if ($isPersistenceEnabled) {
            return;
        }

        throw new RuntimeException(sprintf('The data table has %s persistence disabled.', $context->value));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $dataClass
     *
     * @return T|null
     */
    private function getPersistenceData(PersistenceContext $context, string $dataClass): ?object
    {
        $this->ensurePersistenceEnabled($context);

        $persistenceAdapter = $this->getPersistenceAdapter($context);
        $persistenceSubject = $this->getPersistenceSubject($context);

        if ($persistenceSubject === null) {
            return null;
        }

        return $this->assertPersistenceDataClass(
            $context,
            $dataClass,
            $persistenceAdapter->read(
                $this,
                $persistenceSubject,
            ),
        );
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $dataClass
     *
     * @return T|null
     */
    private function assertPersistenceDataClass(PersistenceContext $context, string $dataClass, mixed $data): ?object
    {
        if ($data === null) {
            return null;
        }

        if ($data instanceof $dataClass) {
            return $data;
        }

        throw new RuntimeException(sprintf(
            'The %s persistence data must be an instance of "%s", "%s" given.',
            $context->value,
            $dataClass,
            get_debug_type($data),
        ));
    }

    private function setPersistenceData(PersistenceContext $context, mixed $data): void
    {
        $this->ensurePersistenceEnabled($context);

        $persistenceAdapter = $this->getPersistenceAdapter($context);
        $persistenceSubject = $this->getPersistenceSubject($context);

        if ($persistenceSubject === null) {
            return;
        }

        $persistenceAdapter->write($this, $persistenceSubject, $data);
    }

    private function getPersistenceAdapter(PersistenceContext $context): PersistenceAdapterInterface
    {
        $adapter = match ($context) {
            PersistenceContext::Sorting => $this->config->getSortingPersistenceAdapter(),
            PersistenceContext::Pagination => $this->config->getPaginationPersistenceAdapter(),
            PersistenceContext::Filtration => $this->config->getFiltrationPersistenceAdapter(),
            PersistenceContext::Personalization => $this->config->getPersonalizationPersistenceAdapter(),
        };

        if (null === $adapter) {
            throw new RuntimeException(sprintf(
                'The data table is configured to use %s persistence, but does not have an adapter.',
                $context->value,
            ));
        }

        return $adapter;
    }

    private function getPersistenceSubject(PersistenceContext $context): ?PersistenceSubjectInterface
    {
        $provider = match ($context) {
            PersistenceContext::Sorting => $this->config->getSortingPersistenceSubjectProvider(),
            PersistenceContext::Pagination => $this->config->getPaginationPersistenceSubjectProvider(),
            PersistenceContext::Filtration => $this->config->getFiltrationPersistenceSubjectProvider(),
            PersistenceContext::Personalization => $this->config->getPersonalizationPersistenceSubjectProvider(),
        };

        if (null === $provider) {
            throw new RuntimeException(sprintf(
                'The data table is configured to use %s persistence, but does not have a subject provider.',
                $context->value,
            ));
        }

        try {
            return $provider->provide();
        } catch (PersistenceSubjectNotFoundException) {
            return null;
        }
    }
}
