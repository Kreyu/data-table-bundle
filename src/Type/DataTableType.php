<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Action\ResolvesBatchSelectionTrait;
use Kreyu\Bundle\DataTableBundle\AsyncLoading;
use Kreyu\Bundle\DataTableBundle\Column\ColumnFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableConfigInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use Kreyu\Bundle\DataTableBundle\Filter\Form\ChoiceLabelUtil;
use Kreyu\Bundle\DataTableBundle\Filter\Type\SearchFilterTypeInterface;
use Kreyu\Bundle\DataTableBundle\HeaderRowView;
use Kreyu\Bundle\DataTableBundle\Label\LabelStrategyInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationView;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;
use Kreyu\Bundle\DataTableBundle\Request\ResolvesTableStateTrait;
use Kreyu\Bundle\DataTableBundle\RowIterator;
use Kreyu\Bundle\DataTableBundle\Twig\BaseTheme;
use Kreyu\Bundle\DataTableBundle\Util\CallbackUtil;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/data-table
 */
final class DataTableType implements DataTableTypeInterface
{
    use ResolvesBatchSelectionTrait;
    use ResolvesTableStateTrait;

    private const MIDNIGHT = '00:00:00.000000';

    public function __construct(
        private readonly array $defaults = [],
    ) {}

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        /** @var array<string, \Closure> $setters */
        $setters = [
            'themes' => $builder->setThemes(...),
            'form_themes' => $builder->setFormThemes(...),
            'column_factory' => $builder->setColumnFactory(...),
            'filter_factory' => $builder->setFilterFactory(...),
            'action_factory' => $builder->setActionFactory(...),
            'exporter_factory' => $builder->setExporterFactory(...),
            'personalization_enabled' => $builder->setPersonalizationEnabled(...),
            'personalization_persistence_enabled' => $builder->setPersonalizationPersistenceEnabled(...),
            'personalization_persistence_adapter' => $builder->setPersonalizationPersistenceAdapter(...),
            'personalization_persistence_subject_provider' =>
                $builder->setPersonalizationPersistenceSubjectProvider(...),
            'personalization_form_factory' => $builder->setPersonalizationFormFactory(...),
            'column_visibility_groups' => $builder->setColumnVisibilityGroups(...),
            'filtration_enabled' => $builder->setFiltrationEnabled(...),
            'filtration_persistence_enabled' => $builder->setFiltrationPersistenceEnabled(...),
            'filtration_persistence_adapter' => $builder->setFiltrationPersistenceAdapter(...),
            'filtration_persistence_subject_provider' => $builder->setFiltrationPersistenceSubjectProvider(...),
            'filtration_form_factory' => $builder->setFiltrationFormFactory(...),
            'sorting_enabled' => $builder->setSortingEnabled(...),
            'sorting_persistence_enabled' => $builder->setSortingPersistenceEnabled(...),
            'sorting_persistence_adapter' => $builder->setSortingPersistenceAdapter(...),
            'sorting_persistence_subject_provider' => $builder->setSortingPersistenceSubjectProvider(...),
            'sorting_clearable' => $builder->setSortingClearable(...),
            'pagination_enabled' => $builder->setPaginationEnabled(...),
            'pagination_persistence_enabled' => $builder->setPaginationPersistenceEnabled(...),
            'pagination_persistence_adapter' => $builder->setPaginationPersistenceAdapter(...),
            'pagination_persistence_subject_provider' => $builder->setPaginationPersistenceSubjectProvider(...),
            'exporting_enabled' => $builder->setExportingEnabled(...),
            'exporting_form_factory' => $builder->setExportFormFactory(...),
            'request_handler' => $builder->setRequestHandler(...),
            'label_strategy' => $builder->setLabelStrategy(...),
            'pagination_factory' => $builder->setPaginationFactory(...),
            'keyset' => $builder->setKeyset(...),
            'keyset_without_count' => $builder->setKeysetWithoutCount(...),
            'group_by' => $builder->setGroupBy(...),
            'async' => $builder->setAsync(...),
            'async_loading' => $builder->setAsyncLoading(...),
            'parameter_names' => $builder->setParameterNames(...),
        ];

        foreach ($setters as $option => $setter) {
            if ($options[$option] === null) {
                continue;
            }

            $setter($options[$option]);
        }

        /** @var int|null $perPage */
        $perPage = $options['per_page'];

        $builder->setDefaultPaginationData(new PaginationData(perPage: $perPage));
    }

    public function buildView(DataTableView $view, DataTableInterface $dataTable, array $options): void
    {
        $visibleColumns = $dataTable->getVisibleColumns();
        $deferred = $dataTable->isDeferred();

        $view->vars = array_replace(
            $view->vars,
            $this->getOptionViewVars($options),
            ['per_page_choices' => $this->getPerPageChoices($dataTable->getConfig(), $options)],
            $this->getConfigViewVars($dataTable->getConfig()),
            $this->getStateViewVars($view, $dataTable),
        );

        $headerRow = $this->createHeaderRowView($view, $dataTable, $visibleColumns);

        $view->headerRow = $headerRow;
        $view->nonPersonalizedHeaderRow = $this->createHeaderRowView($view, $dataTable, $dataTable->getColumns());
        $view->valueRows = $deferred
            ? []
            : new RowIterator(fn () => $this->createGroupedValueRowsViews($view, $dataTable, $visibleColumns));
        $view->pagination = $deferred ? null : $this->createPaginationView($view, $dataTable);
        $view->filters = $this->createFilterViews($view, $dataTable);

        $view->vars = array_replace($view->vars, [
            'header_row' => $headerRow,
            'value_rows' => $view->valueRows,
            'pagination' => $view->pagination,
            'filters' => $view->filters,
            'column_count' => count($headerRow),
            'url_query_parameters' => [],
        ]);

        if (!$deferred) {
            $formViews = $this->createFormViews($view, $dataTable);

            $view->vars = array_replace($view->vars, $formViews);
            $view->vars['url_query_parameters'] = $this->getTableStateParameters(
                $dataTable,
                $formViews['filtration_form'] ?? null,
                $this->getShownPaginationData($dataTable),
            );
        }

        $view->actions = $this->createActionViews($view, $dataTable);
        $view->vars['actions'] = $view->actions;
        $view->vars['batch_actions'] = $this->createBatchActionViews($view, $dataTable);
    }

    public function buildExportView(DataTableView $view, DataTableInterface $dataTable, array $options): void
    {
        $view->vars['translation_domain'] = $dataTable->getConfig()->getOption('translation_domain');

        $columns = $dataTable->getExportableColumns();

        $view->headerRow = $this->createExportHeaderRowView($view, $dataTable, $columns);
        $view->valueRows = new RowIterator(fn () => $this->createExportValueRowsViews($view, $dataTable, $columns));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $this->configureGeneralOptions($resolver);
        $this->configureSortingOptions($resolver);
        $this->configurePaginationOptions($resolver);
        $this->configureFiltrationOptions($resolver);
        $this->configurePersonalizationOptions($resolver);
        $this->configureExportingOptions($resolver);
        $this->configureRowDetailsOptions($resolver);
    }

    public function createDefaultQuery(array $options): mixed
    {
        return null;
    }

    public function getName(): string
    {
        return 'data_table';
    }

    public function getParent(): ?string
    {
        return null;
    }

    private function configureGeneralOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'title' => null,
                'title_translation_parameters' => [],
                'translation_domain' => null,
                'themes' => $this->defaults['themes'] ?? [],
                'form_themes' => $this->defaults['form_themes'] ?? [],
                'column_factory' => $this->defaults['column_factory'] ?? null,
                'action_factory' => $this->defaults['action_factory'] ?? null,
                'request_handler' => $this->defaults['request_handler'] ?? null,
                'label_strategy' => $this->defaults['label_strategy'] ?? null,
                'column_visibility_groups' => [],
                'async' => $this->defaults['async'] ?? false,
                'async_loading' => $this->defaults['async_loading'] ?? AsyncLoading::Lazy,
                'parameter_names' => $this->defaults['parameter_names'] ?? [],
                'group_by' => null,
                'batch_remember_selection' => $this->defaults['batch']['remember_selection'] ?? true,
            ])
            ->setAllowedTypes('title', ['null', 'string', TranslatableInterface::class])
            ->setAllowedTypes('title_translation_parameters', ['array'])
            ->setAllowedTypes('translation_domain', ['null', 'bool', 'string'])
            ->setAllowedTypes('themes', ['null', 'string[]'])
            ->setAllowedTypes('form_themes', 'string[]')
            ->setNormalizer('form_themes', static fn (Options $options, array $formThemes): array => array_values(
                $formThemes,
            ))
            ->setAllowedTypes('column_factory', ['null', ColumnFactoryInterface::class])
            ->setAllowedTypes('action_factory', ['null', ActionFactoryInterface::class])
            ->setAllowedTypes('request_handler', ['null', RequestHandlerInterface::class])
            ->setAllowedTypes('label_strategy', ['null', LabelStrategyInterface::class])
            ->setAllowedTypes('column_visibility_groups', 'array')
            ->setAllowedValues('column_visibility_groups', $this->areColumnVisibilityGroupsValid(...))
            ->setAllowedTypes('async', 'bool')
            ->setAllowedTypes('async_loading', ['string', AsyncLoading::class])
            ->setAllowedValues('async_loading', [
                ...array_column(AsyncLoading::cases(), 'value'),
                ...AsyncLoading::cases(),
            ])
            ->setNormalizer('async_loading', $this->normalizeAsyncLoading(...))
            ->setAllowedTypes('parameter_names', 'string[]')
            ->setNormalizer('parameter_names', $this->normalizeParameterNames(...))
            ->setAllowedTypes('group_by', ['null', 'string', 'callable'])
            ->setAllowedTypes('batch_remember_selection', 'bool')
        ;
    }

    private function normalizeAsyncLoading(Options $options, string|AsyncLoading $asyncLoading): AsyncLoading
    {
        return is_string($asyncLoading) ? AsyncLoading::from($asyncLoading) : $asyncLoading;
    }

    /**
     * @param array<string, string> $parameterNames
     *
     * @return array<string, string>
     */
    private function normalizeParameterNames(Options $options, array $parameterNames): array
    {
        /** @var array<string, string> $defaultParameterNames */
        $defaultParameterNames = $this->defaults['parameter_names'] ?? [];

        return array_replace($defaultParameterNames, $parameterNames);
    }

    private function configureSortingOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'sorting_enabled' => $this->defaults['sorting']['enabled'] ?? true,
                'sorting_clearable' => $this->defaults['sorting']['clearable'] ?? true,
                'sorting_persistence_enabled' => $this->defaults['sorting']['persistence_enabled'] ?? false,
                'sorting_persistence_adapter' => $this->defaults['sorting']['persistence_adapter'] ?? null,
                'sorting_persistence_subject_provider' =>
                    $this->defaults['sorting']['persistence_subject_provider'] ?? null,
            ])
            ->setAllowedTypes('sorting_enabled', 'bool')
            ->setAllowedTypes('sorting_clearable', 'bool')
            ->setAllowedTypes('sorting_persistence_enabled', 'bool')
            ->setAllowedTypes('sorting_persistence_adapter', ['null', PersistenceAdapterInterface::class])
            ->setAllowedTypes('sorting_persistence_subject_provider', [
                'null',
                PersistenceSubjectProviderInterface::class,
            ])
        ;
    }

    private function configurePaginationOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'pagination_enabled' => $this->defaults['pagination']['enabled'] ?? true,
                'pagination_persistence_enabled' => $this->defaults['pagination']['persistence_enabled'] ?? false,
                'pagination_persistence_adapter' => $this->defaults['pagination']['persistence_adapter'] ?? null,
                'pagination_persistence_subject_provider' =>
                    $this->defaults['pagination']['persistence_subject_provider'] ?? null,
                'per_page' => $this->defaults['pagination']['per_page'] ?? PaginationInterface::DEFAULT_PER_PAGE,
                'per_page_choices' => $this->defaults['pagination']['per_page_choices'] ?? [10, 25, 50, 100],
                'pagination_factory' => $this->defaults['pagination']['pagination_factory'] ?? null,
                'page_visible_range' => $this->defaults['pagination']['page_visible_range'] ?? 3,
                'keyset' => false,
                'keyset_without_count' => false,
            ])
            ->setAllowedTypes('pagination_enabled', 'bool')
            ->setAllowedTypes('pagination_persistence_enabled', 'bool')
            ->setAllowedTypes('pagination_persistence_adapter', ['null', PersistenceAdapterInterface::class])
            ->setAllowedTypes('pagination_persistence_subject_provider', [
                'null',
                PersistenceSubjectProviderInterface::class,
            ])
            ->setAllowedTypes('per_page', ['null', 'int'])
            ->setAllowedValues('per_page', static fn (?int $value): bool => $value === null || $value > 0)
            ->setAllowedTypes('per_page_choices', 'int[]')
            ->setAllowedTypes('pagination_factory', ['null', PaginationFactoryInterface::class])
            ->setAllowedTypes('page_visible_range', 'int')
            ->setAllowedValues('page_visible_range', static fn (int $value): bool => $value >= 0)
            ->setAllowedTypes('keyset', ['bool', 'string[]'])
            ->setAllowedValues('keyset', static fn (bool|array $value): bool => $value !== [])
            ->setNormalizer('keyset', static fn (Options $options, bool|array $value): bool|array => is_array($value)
                ? array_values($value)
                : $value)
            ->setAllowedTypes('keyset_without_count', 'bool')
        ;
    }

    private function configureFiltrationOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'filter_factory' => $this->defaults['filtration']['filter_factory'] ?? null,
                'filtration_enabled' => $this->defaults['filtration']['enabled'] ?? false,
                'filtration_persistence_enabled' => $this->defaults['filtration']['persistence_enabled'] ?? false,
                'filtration_persistence_adapter' => $this->defaults['filtration']['persistence_adapter'] ?? null,
                'filtration_persistence_subject_provider' =>
                    $this->defaults['filtration']['persistence_subject_provider'] ?? null,
                'filtration_form_factory' => $this->defaults['filtration']['form_factory'] ?? null,
            ])
            ->setAllowedTypes('filter_factory', ['null', FilterFactoryInterface::class])
            ->setAllowedTypes('filtration_enabled', 'bool')
            ->setAllowedTypes('filtration_persistence_enabled', 'bool')
            ->setAllowedTypes('filtration_persistence_adapter', ['null', PersistenceAdapterInterface::class])
            ->setAllowedTypes('filtration_persistence_subject_provider', [
                'null',
                PersistenceSubjectProviderInterface::class,
            ])
            ->setAllowedTypes('filtration_form_factory', ['null', FormFactoryInterface::class])
        ;
    }

    private function configurePersonalizationOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'personalization_enabled' => $this->defaults['personalization']['enabled'] ?? false,
                'personalization_persistence_enabled' =>
                    $this->defaults['personalization']['persistence_enabled'] ?? false,
                'personalization_persistence_adapter' =>
                    $this->defaults['personalization']['persistence_adapter'] ?? null,
                'personalization_persistence_subject_provider' =>
                    $this->defaults['personalization']['persistence_subject_provider'] ?? null,
                'personalization_form_factory' => $this->defaults['personalization']['form_factory'] ?? null,
            ])
            ->setAllowedTypes('personalization_enabled', 'bool')
            ->setAllowedTypes('personalization_persistence_enabled', 'bool')
            ->setAllowedTypes('personalization_persistence_adapter', ['null', PersistenceAdapterInterface::class])
            ->setAllowedTypes('personalization_persistence_subject_provider', [
                'null',
                PersistenceSubjectProviderInterface::class,
            ])
            ->setAllowedTypes('personalization_form_factory', ['null', FormFactoryInterface::class])
        ;
    }

    private function configureExportingOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'exporter_factory' => $this->defaults['exporting']['exporter_factory'] ?? null,
                'exporting_enabled' => $this->defaults['exporting']['enabled'] ?? false,
                'exporting_form_factory' => $this->defaults['exporting']['form_factory'] ?? null,
            ])
            ->setAllowedTypes('exporter_factory', ['null', ExporterFactoryInterface::class])
            ->setAllowedTypes('exporting_enabled', 'bool')
            ->setAllowedTypes('exporting_form_factory', ['null', FormFactoryInterface::class])
        ;
    }

    private function configureRowDetailsOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('row_details', null)
            ->setAllowedTypes('row_details', ['null', 'array'])
            ->setNormalizer('row_details', $this->normalizeRowDetails(...))
        ;
    }

    /**
     * @param array<string, mixed>|null $rowDetails
     *
     * @return array<array-key, mixed>|null
     */
    private function normalizeRowDetails(Options $options, ?array $rowDetails): ?array
    {
        if ($rowDetails === null) {
            return null;
        }

        $rowDetailsResolver = (new OptionsResolver())
            ->setDefaults([
                'template_path' => null,
                'template_vars' => [],
                'url' => null,
            ])
            ->setAllowedTypes('template_path', ['null', 'string'])
            ->setAllowedTypes('template_vars', ['array', \Closure::class])
            ->setAllowedTypes('url', ['null', \Closure::class])
        ;

        $rowDetails = $rowDetailsResolver->resolve($rowDetails);
        $hasTemplate = $rowDetails['template_path'] !== null;
        $hasUrl = $rowDetails['url'] !== null;

        if ($hasTemplate === $hasUrl) {
            throw new InvalidOptionsException('The "row_details" option needs either "template_path" or "url".');
        }

        return $rowDetails;
    }

    private function areColumnVisibilityGroupsValid(array $columnVisibilityGroups): bool
    {
        foreach (array_keys($columnVisibilityGroups) as $name) {
            $nameValid = is_string($name);

            if (!$nameValid) {
                return false;
            }

            $isStringLabel = is_string($columnVisibilityGroups[$name]);
            $isTranslatableLabel = $columnVisibilityGroups[$name] instanceof TranslatableInterface;
            $labelValid = $isStringLabel || $isTranslatableLabel;

            if (!$labelValid) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function getOptionViewVars(array $options): array
    {
        return [
            'title' => $options['title'],
            'title_translation_parameters' => $options['title_translation_parameters'],
            'translation_domain' => $options['translation_domain'],
            'batch_remember_selection' => $options['batch_remember_selection'],
        ];
    }

    /**
     * Returns the choices with the default page size among them, so users can always go back to it.
     *
     * @param array<string, mixed> $options
     *
     * @return array<int>
     */
    private function getPerPageChoices(DataTableConfigInterface $config, array $options): array
    {
        /** @var array<int> $choices */
        $choices = $options['per_page_choices'];
        $defaultPerPage = $config->getDefaultPaginationData()?->getPerPage();
        $isDefaultMissing = $defaultPerPage !== null && !in_array($defaultPerPage, $choices, strict: true);

        if ($choices === [] || !$isDefaultMissing) {
            return $choices;
        }

        $choices[] = $defaultPerPage;
        sort($choices);

        return $choices;
    }

    /**
     * @return array<string, mixed>
     */
    private function getConfigViewVars(DataTableConfigInterface $config): array
    {
        /** @var list<string> $themes */
        $themes = $config->getThemes();

        return [
            'themes' => BaseTheme::prependTo($themes),
            'form_themes' => $config->getFormThemes(),
            'name' => $config->getName(),
            'data_table_type' => $config->getType()->getInnerType()::class,
            'is_async' => $config->isAsync(),
            'async_loading' => $config->getAsyncLoading()->value,
            'pagination_enabled' => $config->isPaginationEnabled(),
            'sorting_enabled' => $config->isSortingEnabled(),
            'sorting_clearable' => $config->isSortingClearable(),
            'filtration_enabled' => $config->isFiltrationEnabled(),
            'exporting_enabled' => $config->isExportingEnabled(),
            'personalization_enabled' => $config->isPersonalizationEnabled(),
            'page_parameter_name' => $config->getPageParameterName(),
            'per_page_parameter_name' => $config->getPerPageParameterName(),
            'sort_parameter_name' => $config->getSortParameterName(),
            'filtration_parameter_name' => $config->getFiltrationParameterName(),
            'personalization_parameter_name' => $config->getPersonalizationParameterName(),
            'export_parameter_name' => $config->getExportParameterName(),
            'column_visibility_group_parameter_name' => $config->getColumnVisibilityGroupParameterName(),
            'cursor_parameter_name' => $config->getCursorParameterName(),
            'select_all_parameter_name' => $config->getSelectAllParameterName(),
            'column_visibility_groups' => $config->getColumnVisibilityGroups(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getStateViewVars(DataTableView $view, DataTableInterface $dataTable): array
    {
        $activeNonSearchFilterCount = $this->countActiveNonSearchFilters($dataTable);

        return [
            'data_table' => $view,
            'turbo_frame_id' => $dataTable->getTurboFrameId(),
            'async_deferred' => $dataTable->isDeferred(),
            'exporters' => $dataTable->getExporters(),
            'column_visibility_group' => $dataTable->getColumnVisibilityGroup(),
            'has_active_filters' => $dataTable->hasActiveFilters(),
            'has_active_non_search_filters' => $activeNonSearchFilterCount > 0,
            'active_non_search_filter_count' => $activeNonSearchFilterCount,
            'filtration_data' => $dataTable->getFiltrationData(),
            'sorting_data' => $dataTable->getSortingData(),
            'has_batch_actions' => $dataTable->getBatchActions() !== [],
            'batch_selection_limit' => $this->getBatchSelectionLimit(),
            'batch_select_all_enabled' => $this->isBatchSelectAllEnabled($dataTable),
            'batch_selection_scope' => $this->isBatchSelectionRemembered($dataTable)
                ? $dataTable->getBatchSelectionScope()
                : null,
        ];
    }

    private function createPaginationView(DataTableView $view, DataTableInterface $dataTable): ?PaginationView
    {
        if (!$dataTable->getConfig()->isPaginationEnabled()) {
            return null;
        }

        return new PaginationView($view, $dataTable->getPagination());
    }

    /**
     * @return array<ActionView>
     */
    private function createActionViews(DataTableView $view, DataTableInterface $dataTable): array
    {
        return array_map(
            static fn (ActionInterface $action) => $action->createView($view),
            $dataTable->getActions(),
        );
    }

    /**
     * @return array<ActionView>
     */
    private function createBatchActionViews(DataTableView $view, DataTableInterface $dataTable): array
    {
        return array_map(
            static fn (ActionInterface $action) => $action->createView($view),
            $dataTable->getBatchActions(),
        );
    }

    private function countActiveNonSearchFilters(DataTableInterface $dataTable): int
    {
        $filtrationData = $dataTable->getFiltrationData();

        if ($filtrationData === null) {
            return 0;
        }

        $nonPanelFilterNames = [];

        foreach ($dataTable->getFilters() as $name => $filter) {
            $innerType = $filter->getConfig()->getType()->getInnerType();

            if ($innerType instanceof SearchFilterTypeInterface) {
                $nonPanelFilterNames[] = $name;
            }
        }

        foreach ($dataTable->getVisibleColumns() as $name => $column) {
            $hasHeaderFilter = $column->getConfig()->getOption('filter') !== null;

            if ($hasHeaderFilter) {
                $nonPanelFilterNames[] = $name;
            }
        }

        $panelFilters = array_diff_key($filtrationData->getFilters(), array_flip($nonPanelFilterNames));
        $activePanelFilters = array_filter($panelFilters, static fn (FilterData $filter): bool => $filter->hasValue());

        return count($activePanelFilters);
    }

    /**
     * @return array<FilterView>
     */
    private function createFilterViews(DataTableView $view, DataTableInterface $dataTable): array
    {
        if (!$dataTable->getConfig()->isFiltrationEnabled()) {
            return [];
        }

        return array_map(
            static fn (FilterInterface $filter) => $filter->createView(
                $dataTable->getFiltrationData()?->getFilterData($filter) ?? new FilterData(),
                $view,
            ),
            $dataTable->getFilters(),
        );
    }

    /**
     * @param array<ColumnInterface> $columns
     */
    private function createHeaderRowView(
        DataTableView $view,
        DataTableInterface $dataTable,
        array $columns,
    ): HeaderRowView {
        $headerRowView = new HeaderRowView($view);
        $headerRowView->vars['row'] = $headerRowView;
        $headerRowView->vars['attr'] = $dataTable->getConfig()->getHeaderRowAttributes();

        foreach ($columns as $column) {
            $headerRowView->children[$column->getName()] = $column->createHeaderView($headerRowView);
        }

        $headerRowView->vars['children'] = $headerRowView->children;

        return $headerRowView;
    }

    /**
     * @param array<ColumnInterface> $columns
     *
     * @return \Generator<int, ValueRowView>
     */
    private function createValueRowsViews(
        DataTableView $view,
        DataTableInterface $dataTable,
        array $columns,
    ): \Generator {
        /** @var mixed $data */
        foreach ($this->getIndexedItems($dataTable) as $index => $data) {
            $valueRowView = new ValueRowView($view, $index, $data);
            $valueRowView->vars['row'] = $valueRowView;
            $valueRowView->vars['attr'] = $this->getValueRowAttributes($dataTable, $data);
            $valueRowView->vars['row_details'] = $this->createRowDetailsVars($dataTable, $valueRowView);

            foreach ($columns as $column) {
                $valueRowView->children[$column->getName()] = $column->createValueView($valueRowView);
            }

            yield $valueRowView;
        }

        yield from [];
    }

    /**
     * @return \Generator<int, mixed>
     */
    private function getIndexedItems(DataTableInterface $dataTable): \Generator
    {
        $position = 0;

        /**
         * @var mixed $key
         * @var mixed $data
         */
        foreach ($dataTable->getItems() as $key => $data) {
            $index = is_int($key) ? $key : $position++;

            yield $index => $data;
        }
    }

    /**
     * @return array<array-key, mixed>
     */
    private function getValueRowAttributes(DataTableInterface $dataTable, mixed $data): array
    {
        return array_map(
            static fn (mixed $value): mixed => CallbackUtil::isCallback($value) ? $value($data, $dataTable) : $value,
            $dataTable->getConfig()->getValueRowAttributes(),
        );
    }

    /**
     * @return array{id: string, url: mixed, template_path: mixed, template_vars: mixed}|null
     */
    private function createRowDetailsVars(DataTableInterface $dataTable, ValueRowView $valueRowView): ?array
    {
        $config = $dataTable->getConfig();

        /** @var array{template_path: string|null, template_vars: array<array-key, mixed>|\Closure, url: \Closure|null}|null $rowDetails */
        $rowDetails = $config->getOption('row_details');

        if ($rowDetails === null) {
            return null;
        }

        $url = $rowDetails['url'];
        $templateVars = $rowDetails['template_vars'];

        return [
            'id' => sprintf('%s--row-details--%d', $config->getName(), $valueRowView->index),
            'url' => $url === null ? null : $url($valueRowView->data),
            'template_path' => $rowDetails['template_path'],
            'template_vars' => $templateVars instanceof \Closure ? $templateVars($valueRowView->data) : $templateVars,
        ];
    }

    /**
     * @param array<ColumnInterface> $columns
     *
     * @return \Generator<int, ValueRowView>
     */
    private function createGroupedValueRowsViews(
        DataTableView $view,
        DataTableInterface $dataTable,
        array $columns,
    ): \Generator {
        $valueRowViews = $this->createValueRowsViews($view, $dataTable, $columns);
        $groupBy = $dataTable->getConfig()->getGroupBy();

        if ($groupBy === null) {
            yield from $valueRowViews;

            return;
        }

        /** @var mixed $groupValue */
        foreach ($this->splitIntoGroups($valueRowViews, $groupBy) as [$groupValue, $groupRows]) {
            yield $this->createGroupRowView($view, 'group_header', $groupRows[0]->index, $groupValue, $groupRows);

            foreach ($groupRows as $groupRow) {
                yield $groupRow;
            }

            $lastGroupRow = $groupRows[array_key_last($groupRows)];

            yield $this->createGroupRowView($view, 'group_footer', $lastGroupRow->index, $groupValue, $groupRows);
        }
    }

    /**
     * @param iterable<ValueRowView> $valueRowViews
     *
     * @return \Generator<int, array{mixed, non-empty-list<ValueRowView>}>
     */
    private function splitIntoGroups(iterable $valueRowViews, string|callable $groupBy): \Generator
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();
        $groupValue = null;
        $groupRows = [];

        foreach ($valueRowViews as $valueRowView) {
            /** @var mixed $rowGroupValue */
            $rowGroupValue = $this->getGroupValue($valueRowView->data, $groupBy, $propertyAccessor);
            $isSameGroup = $this->isSameGroupValue($rowGroupValue, $groupValue);
            $hasGroupRows = $groupRows !== [];

            if ($hasGroupRows && !$isSameGroup) {
                yield [$groupValue, $groupRows];

                $groupRows = [];
            }

            $groupRows[] = $valueRowView;

            /** @var mixed $groupValue */
            $groupValue = $rowGroupValue;
        }

        if ($groupRows !== []) {
            yield [$groupValue, $groupRows];
        }
    }

    private function isSameGroupValue(mixed $groupValue, mixed $previousGroupValue): bool
    {
        $isDateGroup = $groupValue instanceof \DateTimeInterface && $previousGroupValue instanceof \DateTimeInterface;

        if ($isDateGroup) {
            return $groupValue->format('U.u') === $previousGroupValue->format('U.u');
        }

        return $groupValue === $previousGroupValue;
    }

    private function getGroupValue(
        mixed $data,
        string|callable $groupBy,
        PropertyAccessorInterface $propertyAccessor,
    ): mixed {
        $isPropertyPath = is_string($groupBy);

        if (!$isPropertyPath) {
            return $groupBy($data);
        }

        $isReadable = is_array($data) || is_object($data);

        if (!$isReadable) {
            return null;
        }

        return $propertyAccessor->getValue($data, $groupBy);
    }

    /**
     * @param 'group_header'|'group_footer' $rowType
     * @param list<ValueRowView>            $groupRows
     */
    private function createGroupRowView(
        DataTableView $view,
        string $rowType,
        int $index,
        mixed $groupValue,
        array $groupRows,
    ): ValueRowView {
        $groupRowView = new ValueRowView($view, $index, null);
        $groupRowView->vars['row'] = $groupRowView;
        $groupRowView->vars['row_type'] = $rowType;
        $groupRowView->vars['group_value'] = $groupValue;
        $groupRowView->vars['group_label'] = $this->getGroupLabel($groupValue);
        $groupRowView->vars['group_label_has_time'] = $this->hasGroupLabelTime($groupValue);
        $groupRowView->vars['group_rows'] = $groupRows;

        return $groupRowView;
    }

    private function hasGroupLabelTime(mixed $groupValue): ?bool
    {
        if (!$groupValue instanceof \DateTimeInterface) {
            return null;
        }

        return $groupValue->format('H:i:s.u') !== self::MIDNIGHT;
    }

    private function getGroupLabel(mixed $groupValue): mixed
    {
        if ($groupValue instanceof TranslatableInterface) {
            return $groupValue;
        }

        if ($groupValue instanceof \UnitEnum) {
            return $groupValue->name;
        }

        return $groupValue;
    }

    /**
     * @param array<ColumnInterface> $columns
     */
    private function createExportHeaderRowView(
        DataTableView $view,
        DataTableInterface $dataTable,
        array $columns,
    ): HeaderRowView {
        $headerRowView = new HeaderRowView($view);

        foreach ($columns as $column) {
            $isExportable = $column->getConfig()->isExportable();

            if (!$isExportable) {
                continue;
            }

            $headerRowView->children[$column->getName()] = $column->createExportHeaderView($headerRowView);
        }

        return $headerRowView;
    }

    /**
     * @param array<ColumnInterface> $columns
     *
     * @return \Generator<int, ValueRowView>
     */
    private function createExportValueRowsViews(
        DataTableView $view,
        DataTableInterface $dataTable,
        array $columns,
    ): \Generator {
        if ($columns === []) {
            return;
        }

        /** @var mixed $data */
        foreach ($this->getIndexedItems($dataTable) as $index => $data) {
            $valueRowView = new ValueRowView($view, $index, $data);

            foreach ($columns as $column) {
                $valueRowView->children[$column->getName()] = $column->createExportValueView($valueRowView);
            }

            yield $valueRowView;
        }

        yield from [];
    }

    /**
     * @return array<string, FormView>
     */
    private function createFormViews(DataTableView $view, DataTableInterface $dataTable): array
    {
        $config = $dataTable->getConfig();
        $isFiltrationEnabled = $config->isFiltrationEnabled();
        $isPersonalizationEnabled = $config->isPersonalizationEnabled();
        $isExportingEnabled = $config->isExportingEnabled();
        $formViews = [];

        if ($isFiltrationEnabled) {
            $formViews['filtration_form'] = $this->createFiltrationFormView($view, $dataTable);
        }

        if ($isPersonalizationEnabled) {
            $formViews['personalization_form'] = $this->createPersonalizationFormView($view, $dataTable);
        }

        if ($isExportingEnabled) {
            $formViews['export_form'] = $this->createExportFormView($view, $dataTable);
        }

        return $formViews;
    }

    private function createFiltrationFormView(DataTableView $view, DataTableInterface $dataTable): FormView
    {
        $form = $this->getFiltrationForm($dataTable);
        $formView = $this->createFormView($form, $view, $dataTable);

        $this->applyFilterLabels($formView, $view, $dataTable);
        $this->applyChoiceLabels($form, $formView, $view, $dataTable);

        $headerFields = $this->moveHeaderFields($formView, $view, $dataTable);

        $formView->vars['header_fields'] = $headerFields;
        $view->vars['has_header_filters'] = $headerFields !== [];
        $view->vars['has_invalid_non_search_filters'] = $this->hasInvalidField($formView);

        return $formView;
    }

    private function getFiltrationForm(DataTableInterface $dataTable): FormInterface
    {
        $submittedForm = $dataTable->getFiltrationForm();
        $isRejectedSubmission = $submittedForm?->isSubmitted() === true && !$submittedForm->isValid();

        if ($submittedForm !== null && $isRejectedSubmission) {
            return $submittedForm;
        }

        $form = $dataTable->createFiltrationFormBuilder()->getForm();
        $form->setData($dataTable->getFiltrationData());

        return $form;
    }

    private function applyFilterLabels(FormView $formView, DataTableView $view, DataTableInterface $dataTable): void
    {
        /** @var array<string, FormView> $searchFields */
        $searchFields = $formView->vars['search_fields'];

        foreach ($dataTable->getFilters() as $filterName => $filter) {
            $formName = $filter->getFormName();
            $filterFormView = $formView->children[$formName] ?? $searchFields[$formName] ?? null;

            if ($filterFormView === null) {
                continue;
            }

            $filterView = $view->filters[$filterName];

            /** @var bool|string|TranslatableInterface $label */
            $label = $filterView->vars['label'];

            $filterFormView->vars['label'] = $label;

            if ($label instanceof TranslatableInterface) {
                $filterFormView->vars['label_translation_parameters'] = [];
                $filterFormView->vars['translation_domain'] = null;

                continue;
            }

            $filterFormView->vars['label_translation_parameters'] = $filterView->vars['label_translation_parameters'];
            $filterFormView->vars['translation_domain'] = $filterView->vars['translation_domain'];
        }
    }

    private function applyChoiceLabels(
        FormInterface $form,
        FormView $formView,
        DataTableView $view,
        DataTableInterface $dataTable,
    ): void {
        /** @var array<string, FormView> $searchFields */
        $searchFields = $formView->vars['search_fields'];

        foreach ($dataTable->getFilters() as $filterName => $filter) {
            $formName = $filter->getFormName();
            $filterFormView = $formView->children[$formName] ?? $searchFields[$formName] ?? null;
            $filterView = $view->filters[$filterName];
            $hasFormatter = $filter->getConfig()->getOption('active_filter_formatter') !== null;

            if ($filterFormView === null || $filterView->value === null || $hasFormatter) {
                continue;
            }

            $labels = ChoiceLabelUtil::getLabels(
                $form->get($formName)->get('value'),
                $filterFormView->children['value'],
                $filterView->data?->getValue(),
            );

            if ($labels !== null) {
                $filterView->value = $labels;
                $filterView->vars['value'] = $labels;
            }
        }
    }

    /**
     * @return array<string, FormView>
     */
    private function moveHeaderFields(FormView $formView, DataTableView $view, DataTableInterface $dataTable): array
    {
        $headerFields = [];
        $columnHeaderViews = $view->headerRow->children ?? [];

        foreach ($dataTable->getVisibleColumns() as $name => $column) {
            $hasHeaderFilter = $column->getConfig()->getOption('filter') !== null;

            if (!$hasHeaderFilter) {
                continue;
            }

            $hasFilter = $dataTable->hasFilter($name);

            if (!$hasFilter) {
                continue;
            }

            $formName = $dataTable->getFilter($name)->getFormName();
            $filterFormView = $formView->children[$formName] ?? null;

            if ($filterFormView === null) {
                continue;
            }

            $headerFields[$formName] = $filterFormView;
            $columnHeaderViews[$name]->vars['filter_form'] = $filterFormView;

            unset($formView[$formName]);
        }

        return $headerFields;
    }

    private function hasInvalidField(FormView $formView): bool
    {
        foreach ($formView->children as $fieldView) {
            $isInvalid = $fieldView->vars['valid'] === false;

            if ($isInvalid) {
                return true;
            }
        }

        return false;
    }

    private function createPersonalizationFormView(DataTableView $view, DataTableInterface $dataTable): FormView
    {
        $form = $dataTable->createPersonalizationFormBuilder($view)->getForm();
        $form->setData($dataTable->getPersonalizationData());

        return $this->createFormView($form, $view, $dataTable);
    }

    private function createExportFormView(DataTableView $view, DataTableInterface $dataTable): FormView
    {
        $form = $dataTable->createExportFormBuilder()->getForm();
        $form->setData($dataTable->getExportData());

        return $this->createFormView($form, $view, $dataTable);
    }

    private function createFormView(FormInterface $form, DataTableView $view, DataTableInterface $dataTable): FormView
    {
        $formView = $form->createView();
        $formView->vars['data_table'] = $dataTable;
        $formView->vars['data_table_view'] = $view;

        return $formView;
    }

    private function getShownPaginationData(DataTableInterface $dataTable): ?PaginationData
    {
        $isPaginationEnabled = $dataTable->getConfig()->isPaginationEnabled();

        if (!$isPaginationEnabled) {
            return null;
        }

        $pagination = $dataTable->getPagination();

        return new PaginationData($pagination->getCurrentPageNumber(), $pagination->getItemNumberPerPage());
    }
}
