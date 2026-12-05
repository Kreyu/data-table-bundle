# Infrastructure

Wires every subsystem into Symfony: bundle config and DI tags, Twig rendering and themes, the profiler panel, the maker command, lifecycle events and exceptions.

## DI and config

Nothing to do unless you add a service file, a tag or a config key.

`KreyuDataTableBundle::build()` adds two compiler passes, both before optimization:

- `DefaultConfigurationPass` fills persistence defaults and checks that the default theme exists.
- `RegisterTypesPass` feeds tagged types and type extensions into the registries.

`KreyuDataTableExtension::load()` loads `columns`, `core`, `actions`, `exporter`, `filtration`, `pagination`, `personalization` and `twig` from `src/Resources/config/*.php`. It loads `debug.php` only when `kernel.debug` is on.

It then:

- registers autoconfiguration for the interfaces below
- passes the resolved `defaults` array to `DataTableType` (`kreyu_data_table.type.data_table`, argument `$defaults`)
- sets the `kreyu_data_table.template_directory` parameter
- passes `profiler.max_depth` to the data collector in debug

| Interface | Tag |
|-----------|-----|
| `DataTableTypeInterface` | `kreyu_data_table.type` |
| `DataTableTypeExtensionInterface` | `kreyu_data_table.type_extension` |
| `ColumnTypeInterface` | `kreyu_data_table.column.type` |
| `ColumnTypeExtensionInterface` | `kreyu_data_table.column.type_extension` |
| `FilterTypeInterface` | `kreyu_data_table.filter.type` |
| `FilterTypeExtensionInterface` | `kreyu_data_table.filter.type_extension` |
| `ActionTypeInterface` | `kreyu_data_table.action.type` |
| `ActionTypeExtensionInterface` | `kreyu_data_table.action.type_extension` |
| `ExporterTypeInterface` | `kreyu_data_table.exporter.type` |
| `ExporterTypeExtensionInterface` | `kreyu_data_table.exporter.type_extension` |
| `PersistenceAdapterInterface` | `kreyu_data_table.persistence.adapter` |
| `ProxyQueryFactoryInterface` | `kreyu_data_table.proxy_query.factory` |

`KreyuDataTableExtension::resolveConfiguration()` turns string values of these keys into `Reference`s: `persistence_adapter`, `persistence_subject_provider`, `form_factory`, `column_factory`, `action_factory`, `filter_factory`, `exporter_factory`, `request_handler`, `pagination_factory`, `label_strategy`.

`KreyuDataTableExtension::prepend()` adds two things to `framework`:

- a tag-aware filesystem cache pool `kreyu_data_table.persistence.cache.default`, when FrameworkBundle is registered
- the AssetMapper path `assets/controllers` under the `@kreyu/data-table-bundle` namespace, when AssetMapper is available

### Registries

`RegisterTypesPass::process()` fills arguments 0 and 1 of each registry (`kreyu_data_table.registry`, `.column.registry`, `.filter.registry`, `.action.registry`, `.exporter.registry`):

- Argument 0 is a service locator of tagged types, keyed by the service's class.
- Argument 1 groups tagged extensions by each class in their `getExtendedTypes()`, sorted by tag `priority` (`TypeExtensionUtil::groupByExtendedType()`).

Registries look types up by FQCN in that locator (`TypeRegistryTrait::getResolvedType()`). Unlike Symfony Form, they never instantiate a class that isn't a tagged service.

`kreyu_data_table.registry` also takes every `kreyu_data_table.proxy_query.factory` service through `tagged_iterator` (`src/Resources/config/core.php`).

### Config tree

Root `kreyu_data_table`, defined in `src/DependencyInjection/Configuration.php`. `DataTableType::configureOptions()` reads its option defaults from `defaults`.

| Path | Default | Meaning |
|------|---------|---------|
| `defaults.theme` | `base` | Built-in theme (`base`, `bootstrap_5`, `tabler`, `daisyui`, `tailwind`) or the name of `<template_directory>/theme/<name>.html.twig` |
| `defaults.icons` | `none` | Icon set: `none`, `ux` or `webfont` |
| `defaults.themes` | `[]` | Extra theme templates, appended after the theme and icon templates |
| `defaults.form_themes` | `[]` | Form themes added after the table themes |
| `defaults.column_factory` | `kreyu_data_table.column.factory` | Service id |
| `defaults.action_factory` | `kreyu_data_table.action.factory` | Service id |
| `defaults.request_handler` | `RequestHandlerInterface` | Service id |
| `defaults.label_strategy` | `kreyu_data_table.label_strategy.sentence` | Service id |
| `defaults.async` | `false` | Load the table asynchronously |
| `defaults.async_loading` | `lazy` | `lazy` or `eager` |
| `defaults.parameter_names.{page, per_page, sort, filtration, personalization, export, column_visibility_group, cursor}` | unset | Query parameter names; unset keys keep the option's built-in names |
| `defaults.sorting.{enabled, persistence_enabled, persistence_adapter, persistence_subject_provider, clearable}` | `true`, `false`, `null`, `null`, `true` | |
| `defaults.pagination.{enabled, persistence_enabled, persistence_adapter, persistence_subject_provider}` | `true`, `false`, `null`, `null` | |
| `defaults.pagination.per_page_choices` | `[10, 25, 50, 100]` | |
| `defaults.pagination.pagination_factory` | `kreyu_data_table.pagination.factory` | Service id |
| `defaults.pagination.page_visible_range` | `3` | Minimum `0` |
| `defaults.filtration.{enabled, persistence_enabled, persistence_adapter, persistence_subject_provider}` | `true`, `false`, `null`, `null` | |
| `defaults.filtration.{filter_factory, form_factory}` | `kreyu_data_table.filter.factory`, `form.factory` | Service ids |
| `defaults.personalization.{enabled, persistence_enabled, persistence_adapter, persistence_subject_provider}` | `false`, `false`, `null`, `null` | Personalization is off by default |
| `defaults.personalization.form_factory` | `form.factory` | Service id |
| `defaults.exporting.{enabled, exporter_factory, form_factory}` | `true`, `kreyu_data_table.exporter.factory`, `form.factory` | |
| `template_directory` | `data_table` | App themes and column templates, relative to `twig.default_path` |
| `profiler.max_depth` | `3` | Depth the profiler dumps collected data to |
| `themes` | | Deprecated; copied to `defaults.themes` when that is empty |

The root node runs two `validate()->always()` closures:

1. `Configuration::moveDeprecatedThemesToDefaults()` copies root `themes` into an empty `defaults.themes`.
2. `Configuration::expandDefaultTheme()` rewrites `defaults.themes` to `[theme template, icon template, ...defaults.themes]`, deduplicated.

The theme template is `@KreyuDataTable/theme/<theme>.html.twig` for built-in themes and `<template_directory>/theme/<theme>.html.twig` otherwise.
Theme names must match `^[a-z0-9_]+$`.

| `defaults.icons` | Icon template |
|------------------|---------------|
| `none` | `@KreyuDataTable/theme/icons_none.html.twig` |
| `ux` / `webfont` with `bootstrap_5` | `bootstrap_icons_<icons>` |
| `ux` / `webfont` with `tabler` | `tabler_icons_<icons>` |
| `ux` / `webfont` with any other theme | `icons_<icons>` |

Icon prefixes follow the theme name only. An app theme that extends `tabler` gets `icons_<icons>`, not `tabler_icons_<icons>`.

### Default configuration pass

`DefaultConfigurationPass::process()` runs after the extension:

1. If the app defines no `PersistenceSubjectProviderInterface` and `TokenStorageInterface` exists, it aliases the interface to `kreyu_data_table.persistence.subject_provider.token_storage`.
2. For an app theme, `checkDefaultThemeExists()` looks for `<template_directory>/theme/<theme>.html.twig` in every main-namespace path of `twig.loader.native_filesystem`. It adds a `FileExistenceResource` per path, so creating the file rebuilds the container. No file → `InvalidConfigurationException` naming the path to create. No Twig loader → check skipped.
3. For each `PersistenceContext` with `persistence_enabled: true`, it fills a missing adapter with `kreyu_data_table.<context>.persistence.adapter.cache` (only if `CacheInterface` exists) and a missing subject provider with `PersistenceSubjectProviderInterface` (only if that service exists).

## Twig and theming

`DataTableExtension` (`src/Twig/DataTableExtension.php`) registers the functions, the `data_table_theme` tag and `ColumnParentNodeVisitor`. Rendering lives in `DataTableRenderer` (`src/Twig/DataTableRenderer.php`).

| Function | Renders or returns |
|----------|--------------------|
| `data_table` | block `data_table` |
| `data_table_table` | block `table` |
| `data_table_action_bar` | block `action_bar` |
| `data_table_header_row` | block `header_row` |
| `data_table_value_row` | block `value_row` |
| `data_table_column_label` | block `column_header_label` |
| `data_table_column_header` | block `header` of the column template |
| `data_table_column_value` | block `value` of the column template |
| `data_table_action` | block `kreyu_data_table_action` with `block_name` set from the action's block prefixes |
| `data_table_pagination` | block `pagination`; takes a `DataTableView` or a `PaginationView` |
| `data_table_filters_form`, `data_table_personalization_form`, `data_table_export_form` | blocks `filters_form`, `personalization_form`, `export_form` |
| `data_table_filter_clear_url`, `data_table_column_sort_url`, `data_table_pagination_url` | URLs |
| `data_table_url_query_parameters` | Query parameters from `UrlQueryParametersResolverInterface::resolve()` |
| `data_table_theme_block` | Any block by name, with the template context |

`DataTableRenderer` and `ColumnTemplateResolver` cache lookups per Twig environment and theme list, and are tagged `kernel.reset` (`src/Resources/config/twig.php`).

### Theme list

`DataTableType::buildView()` sets `vars['themes']` to the `themes` option with `@KreyuDataTable/theme/base.html.twig` prepended (`BaseTheme::prependTo()`). Base is never listed twice.

Templates change the list in two ways:

- `{% data_table_theme view 'a.html.twig' 'b.html.twig' %}` or `{% data_table_theme view with [...] %}` appends (`DataTableRenderer::setDataTableThemes()`). With `only`, it replaces the list and keeps base first.
- A `themes` variable passed to a render function (`{{ data_table(view, {themes: [...]}) }}`) replaces the list on the view, base kept. A non-array value → `RuntimeError`.

The same list, followed by `form_themes`, themes the filter, personalization and export forms in `base.html.twig`.

### Block resolution

`DataTableRenderer::renderThemeBlock()` renders through Twig's `BlockChain` with the themes reversed:

- The last listed theme wins.
- Themes that extend an earlier listed theme keep that theme's place. An icon theme listed after `bootstrap_5` still beats an app theme that extends `bootstrap_5`.
- Themes without `extends` can override single blocks, and base blocks that call them pick up the override.
- The context gets `theme`: the last theme defining the block.
- No theme defines the block → `RuntimeError` listing the themes.

### Built-in themes

Files in `src/Resources/views/theme/`:

| Template | Role |
|----------|------|
| `base.html.twig` | All blocks; wires the Stimulus controllers `state`, `batch`, `dialog`, `personalization` |
| `bootstrap_5.html.twig` | Extends `base` |
| `tabler.html.twig` | Extends `bootstrap_5` |
| `daisyui.html.twig`, `tailwind.html.twig` | Extend `base`; `use` `_svg_icons.html.twig` |
| `icons_none`, `icons_ux`, `icons_webfont` | Define only the `icon` block |
| `bootstrap_icons_ux`, `bootstrap_icons_webfont`, `tabler_icons_ux`, `tabler_icons_webfont` | Define only the `icon` block |
| `_svg_icons.html.twig` | SVG icon blocks for `daisyui` and `tailwind` |

### Column templates

Each column renders the `header` and `value` blocks of its `template` option (default `@KreyuDataTable/column/column.html.twig`). Built-in column templates live in `src/Resources/views/column/` and extend the parent type's template. Themed copies live in `src/Resources/views/theme/<theme>/column/` and extend the unthemed one.

The `template` option must sit in `@KreyuDataTable/column/`, `@!KreyuDataTable/column/` or `<template_directory>/column/`, without a `..` segment. `ColumnType` checks it through `ColumnTemplateResolver::getColumnTemplateName()` and throws `\InvalidArgumentException` with a suggested path.

`ColumnTemplateResolver::getCandidates()` builds the lookup list:

1. It collects theme names from each table theme's `extends` chain, last theme first (`TemplateExtendsChain::get()`). Names starting with `_` and bundle icon themes are skipped.
2. For each name it adds `<template_directory>/theme/<name>/column/<file>`. For `@KreyuDataTable/column/` templates it also adds `@KreyuDataTable/theme/<name>/column/<file>`.
3. It adds the template itself last.

`resolve()` returns the first candidate the loader has; none → `LoaderError` listing the candidates. `@!KreyuDataTable/column/` templates skip the lookup.

App templates that `{% extends '@KreyuDataTable/column/...' %}` with a constant name get their parent rewritten by `ColumnParentNodeVisitor` into `ColumnParentExpression`. At render time `DataTableExtension::resolveColumnParent()` returns the next candidate after the calling template, so an app copy in `theme/tabler/column/` still extends the bundle's tabler copy. Outside a data table context the named template is used.

`DataTableExtension::getLastModified()` includes the visitor and expression files, so Twig recompiles templates when they change.

## Profiler

Debug only. `src/Resources/config/debug.php` registers:

- `DataTableDataCollector` (`kreyu_data_table.debug.data_collector`), tagged `data_collector`, template `@KreyuDataTable/data_collector/template.html.twig`
- `DataTableDataExtractor`, which turns columns, filters, actions and exporters into arrays
- `DataCollectorTypeExtension` on `DataTableType`, which adds a `DataCollectorListener` to every table
- decorators for every resolved-type factory and for the column template resolver

`DataCollectorListener` subscribes at priority 255 to `POST_INITIALIZE`, `POST_FILTER`, `POST_PAGINATE` and `POST_SORT`.

The `Resolved*TypeDataCollectorProxy` classes collect view vars after `buildView()` for tables, columns, filters and actions. The exporter proxy collects nothing.

`ColumnTemplateResolverDataCollectorProxy::resolve()` records each column's resolved template and candidates. It warns when an app column template extends a themed or `@!` bundle copy that skips the table theme's copy, and names the template to extend instead.

`DataTableDataCollector::__serialize()` clones the data to `profiler.max_depth`. Collecting after serialization throws `LogicException`.

## Maker

`MakeDataTable` (`src/Maker/MakeDataTable.php`, service `kreyu_data_table.maker`, tag `maker.command`) adds `make:data-table <data-table-class> [entity-class]`. Help text: `src/Resources/help/MakeDataTable.txt`.

It generates `App\DataTable\Type\<Name>DataTableType` from `src/Resources/skeleton/DataTableType.tpl.php`, with default pagination of 25 per page.

With an entity:

- the class gets `@extends AbstractDataTableType<Entity>`
- each readable mapped field gets a sortable column and, where one fits, a Doctrine ORM filter (`MakeDataTable::COLUMN_TYPES`, `FILTER_TYPES`)
- enum fields get `EnumColumnType` and no filter
- associations, unreadable fields and unmapped DBAL types are listed as "add by hand"

It then prints a controller snippet using `DataTableFactoryAwareTrait` and the entity's repository, or `EntityManagerInterface` without one.

## Events

Constants in `src/Event/DataTableEvents.php`, dispatched by `DataTable` through the table's own dispatcher (`DataTable::dispatch()` skips events without listeners).

| Event | Payload class | Mutable |
|-------|---------------|---------|
| `PRE_INITIALIZE`, `POST_INITIALIZE` | `DataTableEvent` | |
| `PRE_PAGINATE`, `POST_PAGINATE` | `DataTablePaginationEvent` | `setPaginationData()` |
| `PRE_SORT`, `POST_SORT` | `DataTableSortingEvent` | `setSortingData()` |
| `PRE_FILTER`, `POST_FILTER` | `DataTableFiltrationEvent` | `setFiltrationData()` |
| `PRE_PERSONALIZE`, `POST_PERSONALIZE` | `DataTablePersonalizationEvent` | `setPersonalizationData()` |
| `PRE_EXPORT` | `DataTableExportEvent` | `setExportData()` |
| `POST_EXPORT` | `DataTablePostExportEvent` | `setExportFile()`; `DataTable::export()` returns the event's file |
| `PRE_BATCH`, `POST_BATCH` | `DataTableBatchEvent` | Fired around each result batch in `DataTable::getItems()` |

Only `PRE_*` changes to the payload reach the table, except `POST_EXPORT`.

## Exceptions

Bundle exceptions live in `src/Exception/`.

| Class | Extends | Implements `ExceptionInterface` | Thrown for |
|-------|---------|---------------------------------|------------|
| `InvalidArgumentException` | `\InvalidArgumentException` | yes | unknown type names, invalid arguments |
| `RuntimeException` | `\RuntimeException` | yes | disabled features, missing persistence adapter or subject provider, `handleRequest()` without a handler |
| `BadMethodCallException` | `\BadMethodCallException` | yes | setters on the locked config from `getDataTableConfig()`, factory or query not set |
| `LogicException` | `\LogicException` | yes | circular type parents, conflicting header filters, nothing to export, missing optional packages |
| `OutOfBoundsException` | `\OutOfBoundsException` | yes | unknown column, filter, action, batch action, row action or exporter name |
| `UnexpectedTypeException` | `\InvalidArgumentException` | **no** | values of the wrong type (`Expected argument of type X, Y given`) |

**`catch (ExceptionInterface)` misses `UnexpectedTypeException`.**

## Gotchas

| Don't | What happens |
|-------|--------------|
| Pass a type class that isn't a tagged service | Registry throws `InvalidArgumentException`; it never instantiates classes the way Symfony Form does |
| Tag a persistence adapter and expect it to be used | Nothing reads `kreyu_data_table.persistence.adapter`; set the adapter in config or in the table option |
| Set `defaults.theme` to an app theme that has no file | Container build fails with `InvalidConfigurationException` naming the path to create |
| Extend `@KreyuDataTable/theme/<theme>/column/...` or `@!KreyuDataTable/column/...` from an app column template | Table theme's copy is skipped; the profiler shows a warning |
| Put a column template outside the three column directories | Column option resolution throws with a suggested path |
| Edit `base.html.twig` to restyle one theme | Every theme changes; override the block in the theme or a later listed theme instead |
| Rely on the profiler outside debug | `debug.php` isn't loaded, so nothing is collected |

## Errors

| Condition | Exception | Where |
|-----------|-----------|-------|
| Theme name breaks `^[a-z0-9_]+$` or isn't a string | `\InvalidArgumentException` | `Configuration::expandDefaultTheme()` |
| App default theme file missing | `InvalidConfigurationException` | `DefaultConfigurationPass::checkDefaultThemeExists()` |
| Tagged service has no class | DI `InvalidArgumentException` | `RegisterTypesPass::getServiceClass()` |
| Unknown type name | `InvalidArgumentException` | `TypeRegistryTrait::getResolvedType()` |
| Type's parent chain loops | `LogicException` | `TypeRegistryTrait::getResolvedType()` |
| Registry service is not the expected interface | `UnexpectedTypeException` | `TypeRegistryTrait::requireInstanceOf()`, `DataTableRegistry::setProxyQueryFactories()` |
| No theme defines the block | Twig `RuntimeError` | `DataTableRenderer::renderThemeBlock()` |
| `themes` render variable isn't an array | Twig `RuntimeError` | `DataTableRenderer::getDecoratedDataTable()` |
| `data_table_pagination` on a table without pagination | Twig `RuntimeError` | `DataTableRenderer::renderPagination()` |
| Column template outside the column directories, or with `..` | `\InvalidArgumentException` | `ColumnTemplateResolver::getColumnTemplateName()` |
| No column template candidate exists | Twig `LoaderError` | `ColumnTemplateResolver::findTemplate()` |
| Entity not mapped by Doctrine ORM | `RuntimeCommandException` | `MakeDataTable::getEntityMetadata()` |

## Tests

| Invariant | Test file |
|-----------|-----------|
| Container compiles, services and aliases exist, unknown default theme fails the build, zero config renders `icons_none`, theme list without base still renders | `tests/Integration/DataTableBundleIntegrationTest.php` |
| Every built-in column type renders through its template | `tests/Integration/ColumnRenderingTest.php` |
| Theme list handling, block resolution, column template lookup, parent rewriting, custom template directory, profiler template warning | `tests/Unit/Twig/DataTableRendererTest.php` |
| `data_table_theme` tag parsing and compiling | `tests/Unit/Twig/DataTableThemeTokenParserTest.php`, `tests/Unit/Twig/DataTableThemeNodeTest.php` |
| Data collector | `tests/Unit/DataCollector/DataTableDataCollectorTest.php` |

## Related

- [type-system.md](type-system.md)
- [core-data-table.md](core-data-table.md)
- [columns.md](columns.md)
- [persistence.md](persistence.md)
- [architecture-overview.md](architecture-overview.md)
