<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

use Kreyu\Bundle\DataTableBundle\Action\ActionFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Exception\BadMethodCallException;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportData;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Label\LabelStrategyInterface;
use Kreyu\Bundle\DataTableBundle\Label\SentenceLabelStrategy;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationData;
use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Type\ResolvedDataTableTypeInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\EventDispatcher\ImmutableEventDispatcher;
use Symfony\Component\Form\FormConfigBuilder;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @template TData = mixed
 *
 * @implements DataTableConfigBuilderInterface<TData>
 */
class DataTableConfigBuilder implements DataTableConfigBuilderInterface
{
    use LockableBuilderTrait;

    private const NAME_PLACEHOLDER = '{name}';

    private bool $paginationEnabled = false;
    private bool $sortingEnabled = false;
    private bool $filtrationEnabled = false;
    private bool $personalizationEnabled = false;
    private bool $exportingEnabled = false;

    private bool $paginationPersistenceEnabled = false;
    private bool $sortingPersistenceEnabled = false;
    private bool $filtrationPersistenceEnabled = false;
    private bool $personalizationPersistenceEnabled = false;

    private ?PersistenceAdapterInterface $paginationPersistenceAdapter = null;
    private ?PersistenceAdapterInterface $sortingPersistenceAdapter = null;
    private ?PersistenceAdapterInterface $filtrationPersistenceAdapter = null;
    private ?PersistenceAdapterInterface $personalizationPersistenceAdapter = null;

    private ?PersistenceSubjectProviderInterface $paginationPersistenceSubjectProvider = null;
    private ?PersistenceSubjectProviderInterface $sortingPersistenceSubjectProvider = null;
    private ?PersistenceSubjectProviderInterface $filtrationPersistenceSubjectProvider = null;
    private ?PersistenceSubjectProviderInterface $personalizationPersistenceSubjectProvider = null;

    private ?FormFactoryInterface $filtrationFormFactory = null;
    private ?FormFactoryInterface $personalizationFormFactory = null;
    private ?FormFactoryInterface $exportFormFactory = null;

    private ?PaginationData $defaultPaginationData = null;
    private ?SortingData $defaultSortingData = null;
    private ?FiltrationData $defaultFiltrationData = null;
    private ?PersonalizationData $defaultPersonalizationData = null;
    private ?ExportData $defaultExportData = null;

    private ?ColumnFactoryInterface $columnFactory = null;
    private ?FilterFactoryInterface $filterFactory = null;
    private ?ActionFactoryInterface $actionFactory = null;
    private ?ExporterFactoryInterface $exporterFactory = null;
    private ?RequestHandlerInterface $requestHandler = null;
    private ?LabelStrategyInterface $labelStrategy = null;
    private ?PaginationFactoryInterface $paginationFactory = null;

    /**
     * @var bool|list<string>
     */
    private bool|array $keyset = false;

    private bool $keysetWithoutCount = false;

    /**
     * @var string|callable|null
     */
    private mixed $groupBy = null;

    private bool $sortingClearable = false;

    private bool $async = false;
    private AsyncLoading $asyncLoading = AsyncLoading::Lazy;

    /**
     * @var array<string, string>
     */
    private array $parameterNames = [];

    /**
     * @var array<string, string|TranslatableInterface>
     */
    private array $columnVisibilityGroups = [];

    private array $themes = [];

    /**
     * @var list<string>
     */
    private array $formThemes = [];

    private array $attributes = [];
    private array $headerRowAttributes = [];
    private array $valueRowAttributes = [];

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(
        /* readonly */ private string $name,
        private ResolvedDataTableTypeInterface $type,
        private EventDispatcherInterface $dispatcher,
        /* readonly */ private array $options = [],
    ) {}

    public function addEventListener(string $eventName, callable $listener, int $priority = 0): static
    {
        $this->dispatcher->addListener($eventName, $listener, $priority);

        return $this;
    }

    public function addEventSubscriber(EventSubscriberInterface $subscriber): static
    {
        $this->dispatcher->addSubscriber($subscriber);

        return $this;
    }

    public function getEventDispatcher(): EventDispatcherInterface
    {
        if (!$this->dispatcher instanceof ImmutableEventDispatcher) {
            $this->dispatcher = new ImmutableEventDispatcher($this->dispatcher);
        }

        return $this->dispatcher;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use {@see DataTableFactoryInterface::createNamedBuilder()} instead.
     */
    public function setName(string $name): static
    {
        trigger_deprecation(
            package: 'kreyu/data-table-bundle',
            version: '0.14',
            message: sprintf(
                'Method "%s()" is deprecated, use "%s::createNamedBuilder()" instead.',
                __METHOD__,
                DataTableFactoryInterface::class,
            ),
        );

        $this->ensureNotLocked();

        $this->name = $name;

        return $this;
    }

    public function getType(): ResolvedDataTableTypeInterface
    {
        return $this->type;
    }

    public function setType(ResolvedDataTableTypeInterface $type): static
    {
        $this->ensureNotLocked();

        $this->type = $type;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    public function hasOption(string $name): bool
    {
        return array_key_exists($name, $this->options);
    }

    public function getOption(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->options) ? $this->options[$name] : $default;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @deprecated since kreyu/data-table-bundle 0.14, use the options passed when the builder is created instead.
     */
    public function setOptions(array $options): static
    {
        trigger_deprecation(
            package: 'kreyu/data-table-bundle',
            version: '0.14',
            message: sprintf(
                'Method "%s()" is deprecated, use the options passed when the builder is created instead.',
                __METHOD__,
            ),
        );

        $this->ensureNotLocked();

        $this->options = $options;

        return $this;
    }

    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use the options passed when the builder is created instead.
     */
    public function setOption(string $name, mixed $value): static
    {
        trigger_deprecation(
            package: 'kreyu/data-table-bundle',
            version: '0.14',
            message: sprintf(
                'Method "%s()" is deprecated, use the options passed when the builder is created instead.',
                __METHOD__,
            ),
        );

        $this->ensureNotLocked();

        $this->options[$name] = $value;

        return $this;
    }

    public function getColumnFactory(): ColumnFactoryInterface
    {
        if ($this->columnFactory === null) {
            throw new BadMethodCallException(sprintf(
                'Column factory is not set. Call "%s::setColumnFactory()" first.',
                $this::class,
            ));
        }

        return $this->columnFactory;
    }

    public function setColumnFactory(ColumnFactoryInterface $columnFactory): static
    {
        $this->ensureNotLocked();

        $this->columnFactory = $columnFactory;

        return $this;
    }

    public function getFilterFactory(): FilterFactoryInterface
    {
        if ($this->filterFactory === null) {
            throw new BadMethodCallException(sprintf(
                'Filter factory is not set. Call "%s::setFilterFactory()" first.',
                $this::class,
            ));
        }

        return $this->filterFactory;
    }

    public function setFilterFactory(FilterFactoryInterface $filterFactory): static
    {
        $this->ensureNotLocked();

        $this->filterFactory = $filterFactory;

        return $this;
    }

    public function getActionFactory(): ActionFactoryInterface
    {
        if ($this->actionFactory === null) {
            throw new BadMethodCallException(sprintf(
                'Action factory is not set. Call "%s::setActionFactory()" first.',
                $this::class,
            ));
        }

        return $this->actionFactory;
    }

    public function setActionFactory(ActionFactoryInterface $actionFactory): static
    {
        $this->ensureNotLocked();

        $this->actionFactory = $actionFactory;

        return $this;
    }

    public function getExporterFactory(): ExporterFactoryInterface
    {
        if ($this->exporterFactory === null) {
            throw new BadMethodCallException(sprintf(
                'Exporter factory is not set. Call "%s::setExporterFactory()" first.',
                $this::class,
            ));
        }

        return $this->exporterFactory;
    }

    public function setExporterFactory(ExporterFactoryInterface $exporterFactory): static
    {
        $this->ensureNotLocked();

        $this->exporterFactory = $exporterFactory;

        return $this;
    }

    public function isExportingEnabled(): bool
    {
        return $this->exportingEnabled;
    }

    public function setExportingEnabled(bool $exportingEnabled): static
    {
        $this->ensureNotLocked();

        $this->exportingEnabled = $exportingEnabled;

        return $this;
    }

    public function getExportFormFactory(): ?FormFactoryInterface
    {
        return $this->exportFormFactory;
    }

    public function setExportFormFactory(?FormFactoryInterface $exportFormFactory): static
    {
        $this->ensureNotLocked();

        $this->exportFormFactory = $exportFormFactory;

        return $this;
    }

    public function getDefaultExportData(): ?ExportData
    {
        return $this->defaultExportData;
    }

    public function setDefaultExportData(?ExportData $defaultExportData): static
    {
        $this->ensureNotLocked();

        $this->defaultExportData = $defaultExportData;

        return $this;
    }

    public function isPersonalizationEnabled(): bool
    {
        return $this->personalizationEnabled;
    }

    public function setPersonalizationEnabled(bool $personalizationEnabled): static
    {
        $this->ensureNotLocked();

        $this->personalizationEnabled = $personalizationEnabled;

        return $this;
    }

    public function isPersonalizationPersistenceEnabled(): bool
    {
        return $this->personalizationPersistenceEnabled;
    }

    public function setPersonalizationPersistenceEnabled(bool $personalizationPersistenceEnabled): static
    {
        $this->ensureNotLocked();

        $this->personalizationPersistenceEnabled = $personalizationPersistenceEnabled;

        return $this;
    }

    public function getPersonalizationPersistenceAdapter(): ?PersistenceAdapterInterface
    {
        return $this->personalizationPersistenceAdapter;
    }

    public function setPersonalizationPersistenceAdapter(
        ?PersistenceAdapterInterface $personalizationPersistenceAdapter,
    ): static {
        $this->ensureNotLocked();

        $this->personalizationPersistenceAdapter = $personalizationPersistenceAdapter;

        return $this;
    }

    public function getPersonalizationPersistenceSubjectProvider(): ?PersistenceSubjectProviderInterface
    {
        return $this->personalizationPersistenceSubjectProvider;
    }

    public function setPersonalizationPersistenceSubjectProvider(
        ?PersistenceSubjectProviderInterface $personalizationPersistenceSubjectProvider,
    ): static {
        $this->ensureNotLocked();

        $this->personalizationPersistenceSubjectProvider = $personalizationPersistenceSubjectProvider;

        return $this;
    }

    public function getPersonalizationFormFactory(): FormFactoryInterface
    {
        if ($this->personalizationFormFactory === null) {
            throw new BadMethodCallException('The personalization form factory must be set before retrieving it.');
        }

        return $this->personalizationFormFactory;
    }

    public function setPersonalizationFormFactory(?FormFactoryInterface $personalizationFormFactory): static
    {
        $this->ensureNotLocked();

        $this->personalizationFormFactory = $personalizationFormFactory;

        return $this;
    }

    public function getDefaultPersonalizationData(): ?PersonalizationData
    {
        return $this->defaultPersonalizationData;
    }

    public function setDefaultPersonalizationData(?PersonalizationData $defaultPersonalizationData): static
    {
        $this->ensureNotLocked();

        $this->defaultPersonalizationData = $defaultPersonalizationData;

        return $this;
    }

    public function getColumnVisibilityGroups(): array
    {
        return $this->columnVisibilityGroups;
    }

    public function setColumnVisibilityGroups(array $columnVisibilityGroups): static
    {
        $this->ensureNotLocked();

        $this->columnVisibilityGroups = $columnVisibilityGroups;

        return $this;
    }

    public function isFiltrationEnabled(): bool
    {
        return $this->filtrationEnabled;
    }

    public function setFiltrationEnabled(bool $filtrationEnabled): static
    {
        $this->ensureNotLocked();

        $this->filtrationEnabled = $filtrationEnabled;

        return $this;
    }

    public function isFiltrationPersistenceEnabled(): bool
    {
        return $this->filtrationPersistenceEnabled;
    }

    public function setFiltrationPersistenceEnabled(bool $filtrationPersistenceEnabled): static
    {
        $this->ensureNotLocked();

        $this->filtrationPersistenceEnabled = $filtrationPersistenceEnabled;

        return $this;
    }

    public function getFiltrationPersistenceAdapter(): ?PersistenceAdapterInterface
    {
        return $this->filtrationPersistenceAdapter;
    }

    public function setFiltrationPersistenceAdapter(?PersistenceAdapterInterface $filtrationPersistenceAdapter): static
    {
        $this->ensureNotLocked();

        $this->filtrationPersistenceAdapter = $filtrationPersistenceAdapter;

        return $this;
    }

    public function getFiltrationPersistenceSubjectProvider(): ?PersistenceSubjectProviderInterface
    {
        return $this->filtrationPersistenceSubjectProvider;
    }

    public function setFiltrationPersistenceSubjectProvider(
        ?PersistenceSubjectProviderInterface $filtrationPersistenceSubjectProvider,
    ): static {
        $this->ensureNotLocked();

        $this->filtrationPersistenceSubjectProvider = $filtrationPersistenceSubjectProvider;

        return $this;
    }

    public function getFiltrationFormFactory(): FormFactoryInterface
    {
        if ($this->filtrationFormFactory === null) {
            throw new BadMethodCallException('The filtration form factory must be set before retrieving it.');
        }

        return $this->filtrationFormFactory;
    }

    public function setFiltrationFormFactory(?FormFactoryInterface $filtrationFormFactory): static
    {
        $this->ensureNotLocked();

        $this->filtrationFormFactory = $filtrationFormFactory;

        return $this;
    }

    public function getDefaultFiltrationData(): ?FiltrationData
    {
        return $this->defaultFiltrationData;
    }

    public function setDefaultFiltrationData(?FiltrationData $defaultFiltrationData): static
    {
        $this->ensureNotLocked();

        $this->defaultFiltrationData = $defaultFiltrationData;

        return $this;
    }

    public function isSortingEnabled(): bool
    {
        return $this->sortingEnabled;
    }

    public function setSortingEnabled(bool $sortingEnabled): static
    {
        $this->ensureNotLocked();

        $this->sortingEnabled = $sortingEnabled;

        return $this;
    }

    public function isSortingPersistenceEnabled(): bool
    {
        return $this->sortingPersistenceEnabled;
    }

    public function setSortingPersistenceEnabled(bool $sortingPersistenceEnabled): static
    {
        $this->ensureNotLocked();

        $this->sortingPersistenceEnabled = $sortingPersistenceEnabled;

        return $this;
    }

    public function isSortingClearable(): bool
    {
        return $this->sortingClearable;
    }

    public function setSortingClearable(bool $sortingClearable): static
    {
        $this->ensureNotLocked();

        $this->sortingClearable = $sortingClearable;

        return $this;
    }

    public function getSortingPersistenceAdapter(): ?PersistenceAdapterInterface
    {
        return $this->sortingPersistenceAdapter;
    }

    public function setSortingPersistenceAdapter(?PersistenceAdapterInterface $sortingPersistenceAdapter): static
    {
        $this->ensureNotLocked();

        $this->sortingPersistenceAdapter = $sortingPersistenceAdapter;

        return $this;
    }

    public function getSortingPersistenceSubjectProvider(): ?PersistenceSubjectProviderInterface
    {
        return $this->sortingPersistenceSubjectProvider;
    }

    public function setSortingPersistenceSubjectProvider(
        ?PersistenceSubjectProviderInterface $sortingPersistenceSubjectProvider,
    ): static {
        $this->ensureNotLocked();

        $this->sortingPersistenceSubjectProvider = $sortingPersistenceSubjectProvider;

        return $this;
    }

    public function getDefaultSortingData(): ?SortingData
    {
        return $this->defaultSortingData;
    }

    public function setDefaultSortingData(?SortingData $defaultSortingData): static
    {
        $this->ensureNotLocked();

        $this->defaultSortingData = $defaultSortingData;

        return $this;
    }

    public function isPaginationEnabled(): bool
    {
        return $this->paginationEnabled;
    }

    public function setPaginationEnabled(bool $paginationEnabled): static
    {
        $this->ensureNotLocked();

        $this->paginationEnabled = $paginationEnabled;

        return $this;
    }

    public function isPaginationPersistenceEnabled(): bool
    {
        return $this->paginationPersistenceEnabled;
    }

    public function setPaginationPersistenceEnabled(bool $paginationPersistenceEnabled): static
    {
        $this->ensureNotLocked();

        $this->paginationPersistenceEnabled = $paginationPersistenceEnabled;

        return $this;
    }

    public function getPaginationPersistenceAdapter(): ?PersistenceAdapterInterface
    {
        return $this->paginationPersistenceAdapter;
    }

    public function setPaginationPersistenceAdapter(?PersistenceAdapterInterface $paginationPersistenceAdapter): static
    {
        $this->ensureNotLocked();

        $this->paginationPersistenceAdapter = $paginationPersistenceAdapter;

        return $this;
    }

    public function getPaginationPersistenceSubjectProvider(): ?PersistenceSubjectProviderInterface
    {
        return $this->paginationPersistenceSubjectProvider;
    }

    public function setPaginationPersistenceSubjectProvider(
        ?PersistenceSubjectProviderInterface $paginationPersistenceSubjectProvider,
    ): static {
        $this->ensureNotLocked();

        $this->paginationPersistenceSubjectProvider = $paginationPersistenceSubjectProvider;

        return $this;
    }

    public function getDefaultPaginationData(): ?PaginationData
    {
        return $this->defaultPaginationData;
    }

    public function setDefaultPaginationData(?PaginationData $defaultPaginationData): static
    {
        $this->ensureNotLocked();

        $this->defaultPaginationData = $defaultPaginationData;

        return $this;
    }

    public function getRequestHandler(): ?RequestHandlerInterface
    {
        return $this->requestHandler;
    }

    public function setRequestHandler(?RequestHandlerInterface $requestHandler): static
    {
        $this->ensureNotLocked();

        $this->requestHandler = $requestHandler;

        return $this;
    }

    public function getLabelStrategy(): LabelStrategyInterface
    {
        return $this->labelStrategy ?? new SentenceLabelStrategy();
    }

    public function setLabelStrategy(?LabelStrategyInterface $labelStrategy): static
    {
        $this->ensureNotLocked();

        $this->labelStrategy = $labelStrategy;

        return $this;
    }

    public function getPaginationFactory(): ?PaginationFactoryInterface
    {
        return $this->paginationFactory;
    }

    public function setPaginationFactory(?PaginationFactoryInterface $paginationFactory): static
    {
        $this->ensureNotLocked();

        $this->paginationFactory = $paginationFactory;

        return $this;
    }

    public function getKeyset(): bool|array
    {
        return $this->keyset;
    }

    public function setKeyset(bool|array $keyset): static
    {
        $this->ensureNotLocked();

        $this->keyset = $keyset;

        return $this;
    }

    public function isKeysetWithoutCount(): bool
    {
        return $this->keysetWithoutCount;
    }

    public function setKeysetWithoutCount(bool $keysetWithoutCount): static
    {
        $this->ensureNotLocked();

        $this->keysetWithoutCount = $keysetWithoutCount;

        return $this;
    }

    public function getGroupBy(): string|callable|null
    {
        return $this->groupBy;
    }

    public function setGroupBy(string|callable|null $groupBy): static
    {
        $this->ensureNotLocked();

        $this->groupBy = $groupBy;

        return $this;
    }

    public function isAsync(): bool
    {
        return $this->async;
    }

    public function setAsync(bool $async): static
    {
        $this->ensureNotLocked();

        $this->async = $async;

        return $this;
    }

    public function getAsyncLoading(): AsyncLoading
    {
        return $this->asyncLoading;
    }

    public function setAsyncLoading(AsyncLoading $asyncLoading): static
    {
        $this->ensureNotLocked();

        $this->asyncLoading = $asyncLoading;

        return $this;
    }

    /**
     * @param array<string, string> $parameterNames
     */
    public function setParameterNames(array $parameterNames): static
    {
        $this->ensureNotLocked();

        $prefixes = $this->getParameterNamePrefixes();
        $unknownKeys = array_diff(array_keys($parameterNames), array_keys($prefixes));

        if ($unknownKeys !== []) {
            throw new InvalidArgumentException(sprintf(
                'Parameter names do not support key "%s". Supported keys are "%s".',
                implode('", "', $unknownKeys),
                implode('", "', array_keys($prefixes)),
            ));
        }

        $this->parameterNames = $parameterNames;

        return $this;
    }

    public function getThemes(): array
    {
        return $this->themes;
    }

    public function addTheme(string $theme): static
    {
        $this->ensureNotLocked();

        $this->themes[] = $theme;

        return $this;
    }

    public function setThemes(array $themes): static
    {
        $this->ensureNotLocked();

        $this->themes = $themes;

        return $this;
    }

    public function getFormThemes(): array
    {
        return $this->formThemes;
    }

    public function setFormThemes(array $formThemes): static
    {
        $this->ensureNotLocked();

        $this->formThemes = $formThemes;

        return $this;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function hasAttribute(string $name): bool
    {
        return array_key_exists($name, $this->attributes);
    }

    public function getAttribute(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->attributes) ? $this->attributes[$name] : $default;
    }

    public function setAttribute(string $name, mixed $value): static
    {
        $this->ensureNotLocked();

        $this->attributes[$name] = $value;

        return $this;
    }

    public function setAttributes(array $attributes): static
    {
        $this->ensureNotLocked();

        $this->attributes = $attributes;

        return $this;
    }

    public function getHeaderRowAttributes(): array
    {
        return $this->headerRowAttributes;
    }

    public function hasHeaderRowAttribute(string $name): bool
    {
        return array_key_exists($name, $this->headerRowAttributes);
    }

    public function getHeaderRowAttribute(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->headerRowAttributes) ? $this->headerRowAttributes[$name] : $default;
    }

    public function setHeaderRowAttribute(string $name, mixed $value): static
    {
        $this->ensureNotLocked();

        $this->headerRowAttributes[$name] = $value;

        return $this;
    }

    public function setHeaderRowAttributes(array $headerRowAttributes): static
    {
        $this->ensureNotLocked();

        $this->headerRowAttributes = $headerRowAttributes;

        return $this;
    }

    public function getValueRowAttributes(): array
    {
        return $this->valueRowAttributes;
    }

    public function hasValueRowAttribute(string $name): bool
    {
        return array_key_exists($name, $this->valueRowAttributes);
    }

    public function getValueRowAttribute(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->valueRowAttributes) ? $this->valueRowAttributes[$name] : $default;
    }

    public function setValueRowAttribute(string $name, mixed $value): static
    {
        $this->ensureNotLocked();

        $this->valueRowAttributes[$name] = $value;

        return $this;
    }

    public function setValueRowAttributes(array $valueRowAttributes): static
    {
        $this->ensureNotLocked();

        $this->valueRowAttributes = $valueRowAttributes;

        return $this;
    }

    public function getPageParameterName(): string
    {
        return $this->getParameterName('page');
    }

    public function getPerPageParameterName(): string
    {
        return $this->getParameterName('per_page');
    }

    public function getSortParameterName(): string
    {
        return $this->getParameterName('sort');
    }

    public function getFiltrationParameterName(): string
    {
        return $this->getParameterName('filtration');
    }

    public function getPersonalizationParameterName(): string
    {
        return $this->getParameterName('personalization');
    }

    public function getExportParameterName(): string
    {
        return $this->getParameterName('export');
    }

    public function getColumnVisibilityGroupParameterName(): string
    {
        return $this->getParameterName('column_visibility_group');
    }

    public function getCursorParameterName(): string
    {
        return $this->getParameterName('cursor');
    }

    public function getDataTableConfig(): DataTableConfigInterface
    {
        $this->ensureNotLocked();
        $this->validateParameterNames();

        $config = clone $this;
        $config->locked = true;

        return $config;
    }

    private function getParameterName(string $key): string
    {
        $prefix = $this->getParameterNamePrefixes()[$key];

        return $this->resolveParameterName($this->parameterNames[$key] ?? null, $prefix);
    }

    /**
     * @return array<string, string>
     */
    private function getParameterNamePrefixes(): array
    {
        return [
            'page' => static::PAGE_PARAMETER,
            'per_page' => static::PER_PAGE_PARAMETER,
            'sort' => static::SORT_PARAMETER,
            'filtration' => static::FILTRATION_PARAMETER,
            'personalization' => static::PERSONALIZATION_PARAMETER,
            'export' => static::EXPORT_PARAMETER,
            'column_visibility_group' => static::COLUMN_VISIBILITY_GROUP_PARAMETER,
            'cursor' => static::CURSOR_PARAMETER,
        ];
    }

    private function resolveParameterName(?string $parameterName, string $prefix): string
    {
        if ($parameterName === null) {
            return implode('_', array_filter([$prefix, $this->name]));
        }

        return str_replace(self::NAME_PLACEHOLDER, $this->name, $parameterName);
    }

    private function validateParameterNames(): void
    {
        $resolvedNames = [];

        foreach (array_keys($this->getParameterNamePrefixes()) as $key) {
            $resolvedName = $this->getParameterName($key);

            $this->validateParameterName($key, $resolvedName);

            $resolvedNames[$key] = $resolvedName;
        }

        $nameCounts = array_count_values($resolvedNames);
        $duplicateNames = array_keys(array_filter($nameCounts, static fn (int $count): bool => $count > 1));

        if ($duplicateNames !== []) {
            throw new InvalidArgumentException(sprintf(
                'Data table "%s" must use distinct parameter names, "%s" is used more than once.',
                $this->name,
                implode('", "', $duplicateNames),
            ));
        }
    }

    private function validateParameterName(string $key, string $parameterName): void
    {
        $nameValid = $parameterName !== '' && FormConfigBuilder::isValidName($parameterName);

        if (!$nameValid) {
            throw new InvalidArgumentException(sprintf(
                'Data table "%3$s" has an invalid "%1$s" parameter name "%2$s". Names must start with a letter, digit or underscore and contain only letters, digits, underscores ("_"), hyphens ("-") and colons (":").',
                $key,
                $parameterName,
                $this->name,
            ));
        }
    }
}
