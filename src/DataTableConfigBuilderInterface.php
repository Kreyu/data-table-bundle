<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

use Kreyu\Bundle\DataTableBundle\Action\ActionFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableBatchEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableExportEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableFiltrationEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTablePaginationEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTablePersonalizationEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTablePostExportEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableSortingEvent;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportData;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Label\LabelStrategyInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationData;
use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Type\ResolvedDataTableTypeInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @template TData = mixed
 */
interface DataTableConfigBuilderInterface extends DataTableConfigInterface
{
    /**
     * @param (callable(DataTableEvent<TData>): mixed)|(callable(DataTableBatchEvent<TData>): mixed)|(callable(DataTablePaginationEvent<TData>): mixed)|(callable(DataTableSortingEvent<TData>): mixed)|(callable(DataTableFiltrationEvent<TData>): mixed)|(callable(DataTablePersonalizationEvent<TData>): mixed)|(callable(DataTableExportEvent<TData>): mixed)|(callable(DataTablePostExportEvent<TData>): mixed) $listener
     */
    public function addEventListener(string $eventName, callable $listener, int $priority = 0): static;

    public function addEventSubscriber(EventSubscriberInterface $subscriber): static;

    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use {@see DataTableFactoryInterface::createNamedBuilder()} instead.
     */
    public function setName(string $name): static;

    public function setType(ResolvedDataTableTypeInterface $type): static;

    /**
     * @param array<string, mixed> $options
     *
     * @deprecated since kreyu/data-table-bundle 0.14, use the options passed when the builder is created instead.
     */
    public function setOptions(array $options): static;

    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use the options passed when the builder is created instead.
     */
    public function setOption(string $name, mixed $value): static;

    public function setColumnFactory(ColumnFactoryInterface $columnFactory): static;

    public function setFilterFactory(FilterFactoryInterface $filterFactory): static;

    public function setActionFactory(ActionFactoryInterface $actionFactory): static;

    public function setExporterFactory(ExporterFactoryInterface $exporterFactory): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/exporting
     */
    public function setExportingEnabled(bool $exportingEnabled): static;

    public function setExportFormFactory(?FormFactoryInterface $exportFormFactory): static;

    public function setDefaultExportData(?ExportData $defaultExportData): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/personalization
     */
    public function setPersonalizationEnabled(bool $personalizationEnabled): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/persistence
     */
    public function setPersonalizationPersistenceEnabled(bool $personalizationPersistenceEnabled): static;

    public function setPersonalizationPersistenceAdapter(
        ?PersistenceAdapterInterface $personalizationPersistenceAdapter,
    ): static;

    public function setPersonalizationPersistenceSubjectProvider(
        ?PersistenceSubjectProviderInterface $personalizationPersistenceSubjectProvider,
    ): static;

    public function setPersonalizationFormFactory(?FormFactoryInterface $personalizationFormFactory): static;

    public function setDefaultPersonalizationData(?PersonalizationData $defaultPersonalizationData): static;

    /**
     * @param array<string, string|TranslatableInterface> $columnVisibilityGroups
     *
     * @see https://data-table-bundle.swroblewski.pl/docs/features/column-visibility-groups
     */
    public function setColumnVisibilityGroups(array $columnVisibilityGroups): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/filtering
     */
    public function setFiltrationEnabled(bool $filtrationEnabled): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/persistence
     */
    public function setFiltrationPersistenceEnabled(bool $filtrationPersistenceEnabled): static;

    public function setFiltrationPersistenceAdapter(?PersistenceAdapterInterface $filtrationPersistenceAdapter): static;

    public function setFiltrationPersistenceSubjectProvider(
        ?PersistenceSubjectProviderInterface $filtrationPersistenceSubjectProvider,
    ): static;

    public function setFiltrationFormFactory(FormFactoryInterface $filtrationFormFactory): static;

    public function setDefaultFiltrationData(?FiltrationData $defaultFiltrationData): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/sorting
     */
    public function setSortingEnabled(bool $sortingEnabled): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/persistence
     */
    public function setSortingPersistenceEnabled(bool $sortingPersistenceEnabled): static;

    public function setSortingClearable(bool $sortingClearable): static;

    public function setSortingPersistenceAdapter(?PersistenceAdapterInterface $sortingPersistenceAdapter): static;

    public function setSortingPersistenceSubjectProvider(
        ?PersistenceSubjectProviderInterface $sortingPersistenceSubjectProvider,
    ): static;

    public function setDefaultSortingData(?SortingData $defaultSortingData): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/pagination
     */
    public function setPaginationEnabled(bool $paginationEnabled): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/persistence
     */
    public function setPaginationPersistenceEnabled(bool $paginationPersistenceEnabled): static;

    public function setPaginationPersistenceAdapter(?PersistenceAdapterInterface $paginationPersistenceAdapter): static;

    public function setPaginationPersistenceSubjectProvider(
        ?PersistenceSubjectProviderInterface $paginationPersistenceSubjectProvider,
    ): static;

    public function setDefaultPaginationData(?PaginationData $defaultPaginationData): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/extensibility
     */
    public function setRequestHandler(?RequestHandlerInterface $requestHandler): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/extensibility
     */
    public function setLabelStrategy(?LabelStrategyInterface $labelStrategy): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/pagination
     */
    public function setPaginationFactory(?PaginationFactoryInterface $paginationFactory): static;

    /**
     * @param bool|list<string> $keyset
     *
     * @see https://data-table-bundle.swroblewski.pl/docs/features/pagination
     */
    public function setKeyset(bool|array $keyset): static;

    public function setKeysetWithoutCount(bool $keysetWithoutCount): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/grouping
     */
    public function setGroupBy(string|callable|null $groupBy): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/asynchronicity
     */
    public function setAsync(bool $async): static;

    public function setAsyncLoading(AsyncLoading $asyncLoading): static;

    /**
     * @param array<string, string> $parameterNames
     */
    public function setParameterNames(array $parameterNames): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/theming
     */
    public function addTheme(string $theme): static;

    /**
     * @see https://data-table-bundle.swroblewski.pl/docs/features/theming
     */
    public function setThemes(array $themes): static;

    /**
     * @param list<string> $formThemes
     */
    public function setFormThemes(array $formThemes): static;

    public function setAttribute(string $name, mixed $value): static;

    public function setAttributes(array $attributes): static;

    public function setHeaderRowAttribute(string $name, mixed $value): static;

    public function setHeaderRowAttributes(array $headerRowAttributes): static;

    public function setValueRowAttribute(string $name, mixed $value): static;

    public function setValueRowAttributes(array $valueRowAttributes): static;

    public function getDataTableConfig(): DataTableConfigInterface;
}
