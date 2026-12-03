# Unreleased

## Breaking changes

- **Symfony 6.4 or higher is required.** Symfony 6.0–6.3 are no longer supported. PHP 8.1 stays the minimum.
- **Twig 3.28 or higher is required.** Clear the Twig cache after upgrading: compiled templates call methods that moved.
- **`symfony/twig-bridge` 6.4.16, 7.1.9 or higher is required.** Older versions fail to compile the bundle's templates with current Twig ("EmptyNode cannot have children"). Symfony 7.0 is no longer supported.
- **`symfony/yaml` is required.** The translation catalogs are YAML.
- **OpenSpout 5 is not supported.** The bundle declares a conflict with `openspout/openspout` 5. The OpenSpout exporters need version 4.
- **Column values render from one Twig template per column type.** The new `template` column option names it; templates are in `@KreyuDataTable/column/`. A custom type's template extends its parent type's template and calls `{{ parent() }}`.
  - Removed theme blocks: `column_value`, every `column_<type>_value` and `column_<type>_header`, `kreyu_data_table_column_value`, `kreyu_data_table_column_header`. A theme that still defines one throws a `LogicException` that says where the markup goes.
  - Themes style columns through themed copies of the templates, in directories listed in the new `column_template_paths` theme block. The copy of a bundle template is `<directory>/<file name>`. The copy of any other template is `<directory>/<template name without the leading @>`.
  - Removed: the `block_prefix` column option and the `block_name`, `block_theme` and `theme` variables in column templates. `column_header`, `column_header_label` and `column_header_filter` are still theme blocks.
  - Removed from the daisyUI theme: the `end_aligned_column_value` and `checkbox_column_input` helper blocks.
- **`base` renders every feature.** Its `action_bar` now holds the title, global actions, search, the filter form, the export and personalization dialogs and the batch action bar. A page that also calls `data_table_filters_form()`, `data_table_personalization_form()` or `data_table_export_form()` with the `base` theme shows them twice. Dropdown actions render as `<details>`. The `async_placeholder` progress bar has no inline `style`.
- **`defaults.themes` is empty by default.** With no `theme` and no `themes`, tables use `base.html.twig` and `icons_none.html.twig`.
- **The per-page select submits through the `state` Stimulus controller** instead of an inline `onchange` (the `select_form` block). Enable the controller in `assets/controllers.json`. Custom themes that override `select_form` without `parent()` must keep its `data-action` attribute.
- **Rendering moved from `DataTableExtension` to `DataTableRendererInterface`.** The extension is `final`, takes the renderer as its only constructor argument and no longer has the render, URL and `setDataTableThemes()` methods.
- **Registries create types on demand.** Their constructors take a PSR-11 container of types and the type extensions grouped by extended type: `(ContainerInterface $types, array $typeExtensions, …)`. An invalid type or type extension throws when the type is requested, not when the registry is built.
- **`ExporterTypeInterface::export()` returns `?ExportFile`.** `null` hands the export to the parent type. `ExporterType::export()` returns `null` instead of throwing. `OpenSpoutExporterType` and `PhpSpreadsheetExporterType` no longer define `export()`; they inherit the one that returns `null`.
- **`ActionsColumnType` has no constructor argument.** It builds actions with the data table's configured action factory.
- **`getOption('async_loading')` returns an `AsyncLoading` enum.** The option still accepts `'lazy'` and `'eager'`.
- **An application alias of `PersistenceSubjectProviderInterface` becomes the default subject provider** of every feature. The `kreyu_data_table.filtration.persistence.adapter` and `kreyu_data_table.personalization.persistence.adapter` tags are removed; nothing read them.
- **`ExporterTypeTestCase::createDataTableView()` keys row children `column_0`, `column_1`, …** instead of `0`, `1`, …. Associative rows work too.
- **The `ActionsColumnType` action `type_options` accepts arrays only.** A callable was accepted before but always failed at render.
- **Doctrine ORM 3.7 or higher is required.** The Doctrine bridge uses `OffsetPaginator` instead of the deprecated `Paginator`. Custom implementations must follow the new signatures:
  - `PaginatorFactoryInterface::create(QueryBuilder $queryBuilder, Query $query, array $hints = []): OffsetPaginator`
  - `DoctrineOrmResultSetFactoryInterface::create(OffsetPaginator $paginator, Query $query, int $batchSize = 5000): ResultSet`
  - Exports run the count query once per batch (`OffsetPaginator` always counts), instead of once per export.
- **New interface methods.** Custom implementations of these interfaces must add them:
  - `DataTableInterface`: `setColumnVisibilityGroup()`, `getColumnVisibilityGroup()`, `isDeferred()`
  - `DataTableConfigInterface`: `getPaginationFactory()`, `getColumnVisibilityGroups()`, `getColumnVisibilityGroupParameterName()`, `getGroupBy()`, `isAsync()`, `getAsyncLoading()`
  - `DataTableConfigBuilderInterface`: `setPaginationFactory()`, `setColumnVisibilityGroups()`, `setGroupBy()`, `setAsync()`, `setAsyncLoading()`, `setParameterNames()`
  - `DataTableTypeInterface` and `ResolvedDataTableTypeInterface`: `createDefaultQuery()`
  - `DataTableTypeExtensionInterface`: `buildExportView()`
  - `ResolvedExporterTypeInterface`: `export()`
  - `DataTableDataCollectorInterface`: `collectColumnTemplateWarning()`, `getColumnTemplateWarningCount()`
- **Dotted filter names use `:` in URLs.** `filter_products[author.name]` is now sent as `filter_products[author:name]` instead of `filter_products[author__name]`. Bookmarked URLs with the old key no longer apply that filter.
- **`base` renders the confirmation dialog for link, button, form and dropdown item actions that set `confirmation`.** Confirmation stays opt-in (`false` by default). Custom themes that render their own dialog for these actions must turn the built-in one off with `{% with { confirmation: false } %}{{ parent() }}{% endwith %}`.
- **`base` shows active filter chips in `action_bar`.** Custom themes that render chips elsewhere show them twice.
- **The `bootstrap-modal` Stimulus controller is deprecated.** Modals and confirmations use the native `<dialog>` element through the new `dialog` controller. Enable it in `assets/controllers.json`.
- **`MoneyColumnType` extends `NumberColumnType`** through `getParent()`, so `NumberColumnType` type extensions now apply to money columns too.
- **Exports write values that start with `=` as plain text.** PhpSpreadsheet and OpenSpout exporters wrote them as formulas before, so text typed by a user could run as a formula in the exported file. CSV has no text cells, so the CSV exporters write such values with a leading `'` (`=1+1` becomes `'=1+1`). Set `pre_calculate_formulas` to `true` to export formulas again.
- **`pre_calculate_formulas` defaults to `false` and is an option of every exporter.** It was `true` and existed only on the PhpSpreadsheet exporters.
- **`FormActionType` throws when `csrf_token_id` is set and `method` is `GET`.** The token would be sent in the URL.
- **`header_translation_domain`, `value_translation_domain` and the date column `timezone` option reject `true`.** It meant nothing and broke rendering.
- **`NumericFilterType` offers greater than, greater than or equal, less than and less than or equal** instead of contains, not contains, starts with and ends with. Tables that set one of the removed operators must change it.
- **The date-time filter chip shows no seconds** unless `form_options.with_seconds` is `true`, the same as the form field.
- **`ExportData::fromArray()` exports all pages by default**, like `new ExportData()`. It exported the current page before.
- **Batch actions write the selected ids to `data-<identifier>` with hyphens.** `identifier_name: product_id` gives `data-product-id`, not `data-product_id`. Scripts that read `dataset.product_id` must read `dataset.productId`.
- **`ArrayProxyQuery` with an explicit total item count treats the data as the current page** and doesn't slice it. Sorting sorts that page only.

## Features

- **[Feature]** Symfony 8, PHP 8.5 and Twig 4 support
- **[Feature]** Column header filters: the column `filter` and `filter_options` options render a filter in the column header (https://github.com/Kreyu/data-table-bundle/pull/239)
- **[Feature]** Column visibility groups: the data table `column_visibility_groups` option and the column `column_visibility_groups` option (https://github.com/Kreyu/data-table-bundle/pull/241)
- **[Feature]** Header filters apply without a submit button: selects, checkboxes and radios on change, text and date fields on Enter. Choosing an operator doesn't submit
- **[Feature]** Row grouping with the data table `group_by` option (https://github.com/Kreyu/data-table-bundle/pull/257). Values are compared with `===`: `DateTime` values with the same date and time form one group, other objects only when they're the same instance, so value objects hydrated per row (UUIDs, money) need a `group_by` callable that returns a scalar. The group header shows enums and translatable values through the `group_label` variable, and dates in the locale's format (`group_label_has_time` adds the time). Locales other than English need the PHP `intl` extension
- **[Feature]** Data table types can provide their own query with `createDefaultQuery()` (https://github.com/Kreyu/data-table-bundle/pull/252)
- **[Feature]** Deferred data table loading through lazy Turbo frames, with the `async` and `async_loading` options, the `AsyncLoading` enum and `isAsync()` / `getAsyncLoading()` on the config (https://github.com/Kreyu/data-table-bundle/pull/240)
- **[Feature]** Column templates: one Twig template per column type, extended with `{% extends %}` and `{{ parent() }}`, set with the column `template` option
- **[Feature]** Themed column templates per data table, through the `column_template_paths` theme block
- **[Feature]** `defaults.theme` and `defaults.icons` select a shipped theme and its icon theme with one value each
- **[Feature]** Tailwind CSS 4 theme: `@KreyuDataTable/themes/tailwind.html.twig`
- **[Feature]** `icons_none.html.twig` icon theme that renders no icons
- **[Feature]** The profiler lists columns whose template skips a theme's column template, with the count in the toolbar
- **[Feature]** Replaceable renderer: decorate or alias `DataTableRendererInterface` and `ColumnTemplateResolverInterface`
- **[Feature]** Custom query parameter names with the `parameter_names` option and `defaults.parameter_names`. Invalid or duplicate names throw when the config is built
- **[Feature]** The `base` action bar is split into blocks that themes restyle with `{{ parent() }}` and `*_attr` variables: `action_bar_header`, `action_bar_title`, `action_bar_toolbar`, `action_bar_filters`, `action_bar_filters_icon`, `toolbar_dialog_content`, `export_form_fields`, `export_form_submit`, `personalization_form_column_list`, `personalization_form_column_list_items`
- **[Feature]** Exporter types without their own `export()` use their parent type's export
- **[Feature]** `DataTableEvents::POST_EXPORT` event to change or replace the exported file
- **[Feature]** Data table type extensions can change the export view with `buildExportView()`
- **[Feature]** `ChainPersistenceClearer`: `PersistenceClearerInterface` clears through every service tagged `kreyu_data_table.persistence.clearer`
- **[Feature]** Service aliases for `RequestHandlerInterface` and `PersistenceSubjectProviderInterface`
- **[Feature]** Doctrine ORM paginator factory, alias resolver, result set factory, expression factory and parameter factory are services with interface aliases; the filter handler is the `kreyu_data_table.doctrine_orm.filter.handler` service
- **[Feature]** `HttpFoundationRequestHandler` steps are `protected`
- **[Feature]** Replaceable pagination factory (`PaginationFactoryInterface`) and the `page_visible_range` option (https://github.com/Kreyu/data-table-bundle/issues/219)
- **[Feature]** daisyUI 5 theme: `@KreyuDataTable/themes/daisyui.html.twig`
- **[Feature]** Native `<dialog>` modals and confirmations, with attribute hooks for the modal, its box, title, description, close and cancel buttons
- **[Feature]** Theme attribute hooks: `root_attr`, `cell_attr`, `value_cell_attr`, `active_filters_attr`, `disabled_attr`
- **[Feature]** `FormActionType` `csrf_token_id` option
- **[Feature]** The action `identifier` view variable
- **[Feature]** `has_active_non_search_filters` view variable and `FiltrationData::hasActiveFiltersExcept()`
- **[Feature]** Date filter chips are formatted in the current locale
- **[Feature]** Personalization supports dotted column names (`author.name`)

## Bugfixes

- **[Bugfix]** Sort and pagination links keep the search term and dotted filter names
- **[Bugfix]** Clear filter links work for dotted filter names
- **[Bugfix]** Dotted filter names no longer throw in the filtration view
- **[Bugfix]** Array data keeps its pagination when sorted after paginating
- **[Bugfix]** Personalization and intl number formatter options work on Symfony 8
- **[Bugfix]** Confirmations on dropdown item actions are no longer ignored
- **[Bugfix]** Dialogs no longer stay open after navigating back with Turbo
- **[Bugfix]** Resolved type factory service aliases point to existing services
- **[Bugfix]** A `null` confirmation type no longer breaks the Bootstrap 5 theme
- **[Bugfix]** The OpenSpout `value_row_style` callable receives the value row instead of the header row
- **[Bugfix]** Doctrine queries selecting a function expression no longer throw when resolving aliases
- **[Bugfix]** A page or per-page URL parameter of `0` or less falls back to `1`. `perPage=0` loaded every row before.
- **[Bugfix]** OpenSpout ODS exports no longer break on a value that starts with `=`
- **[Bugfix]** The bundle boots without DoctrineBundle
- **[Bugfix]** Batch modal actions send the selected rows (https://github.com/Kreyu/data-table-bundle/issues/229, https://github.com/Kreyu/data-table-bundle/pull/244)
- **[Bugfix]** The daisyUI theme shows the column visibility group selector and styles header filters
- **[Bugfix]** Row grouping by a date or an enum no longer throws
- **[Bugfix]** `ActionsColumnType` uses the data table's `action_factory`
- **[Bugfix]** The `has_header_filters` view variable is no longer lost, so the Bootstrap 5 theme top-aligns headers with filters
- **[Bugfix]** Row checkboxes are labeled "Select row" instead of "Select all checkbox"
- **[Bugfix]** The deprecated root-level `themes` config is moved to `defaults.themes` again
- **[Bugfix]** The profiler panel no longer fails on dropdown child actions
- **[Bugfix]** The pagination and sorting cache adapters no longer carry the personalization adapter tag
- **[Bugfix]** PDF exports end in `.pdf` instead of `.dompdf`, `.mpdf` or `.tcpdf`
- **[Bugfix]** PhpSpreadsheet CSV, XLS, ODS and HTML exports no longer end with an empty row
- **[Bugfix]** `ExporterTypeTestCase::createDataTableView()` builds views the exporters can read; values exported empty before
- **[Bugfix]** `FiltrationData::fromArray()` reads `['value' => …, 'operator' => …]` as filter data instead of using the whole array as the value
- **[Bugfix]** `ArrayProxyQuery` with an explicit total item count shows pages after the first
- **[Bugfix]** `header_translation_parameters: null` no longer breaks the header
- **[Bugfix]** A money column with a `divisor` renders an empty value as empty instead of `0`
- **[Bugfix]** Batch elements without an `href`, such as form actions, no longer get an `href="…/null?…"` attribute
- **[Bugfix]** `disabled_attr` applies to disabled pagination links in the Bootstrap 5 and Tabler themes
- **[Bugfix]** The Tabler theme keeps `table_attr` set by your theme
- **[Bugfix]** The `data_table_form_aware` deprecation names this bundle instead of `twig/twig`

## Deprecations

- `FilterTypeExtensionInterface::apply()` is deprecated. The bundle never calls it; use a filter handler or the `PRE_HANDLE` / `POST_HANDLE` filter events.

# 0.17

## Breaking changes

### Type classes are now final

Built-in data table, column, filter, action and exporter types are now marked as "final".
This promotes the usage of `getParent()` method instead of PHP inheritance.

### Removed extension mechanisms

The extensions (not *type* extensions!) were a mechanisms copied from Symfony Form component.
Their main purpose was to provide a way to load type and type extension classes manually.
In most cases, that would be used only outside the framework, which is out of scope of this bundle.

Everything related with extensions is now completely removed.
Every type and type extension class defined in the container is now passed directly to the registry classes.

# 0.16

- **[Feature]** French translation (https://github.com/Kreyu/data-table-bundle/pull/53)
- **[Feature]** Doctrine ORM expression transformers with built-in `lower`, `upper` and `trim` options (https://github.com/Kreyu/data-table-bundle/issues/50)
- **[Feature]** Filter handler events
- **[Docs]** New documentation, written using [VitePress](https://vitepress.dev/)

# 0.15

- **[Feature]** Integration with AssetMapper (https://github.com/Kreyu/data-table-bundle/issues/42)

# 0.14

- **[Feature]** Data table events
- **[Feature]** Column `priority` option to allow setting order of columns
- **[Feature]** Column `visible` option to allow setting visibility of columns
- **[Feature]** Column `personalizable` option to allow excluding the column from personalization
- **[Feature]** More verbose filter type form-related options such as `form_type`, `operator_form_type`
- **[Feature]** Ability to set hydration mode of the Doctrine ORM proxy query
- **[Feature]** Data table builder's `setSearchHandler` method for easier search definition
- **[Feature]** The `CollectionColumnType` default separator changed `', '` (with space after comma) instead of `','`
- **[Feature]** Ability to create `ExportData` with exporter name string
- **[Feature]** Ability to provide property path in the `SortingColumnData`. The data table ensures valid property path is given (backwards compatible)
- **[Feature]** The Doctrine ORM `EntityFilterType` no longer requires `form_options.choice_value` option as the identifier field name will be retrieved from Doctrine class metadata by default
- **[Feature]** The `DateColumnType` that works exactly like `DateTimeColumnType`, but with date-only format by default
- **[Breaking change]** The data table type persistence subject options are removed in favor of subject provider options (see more)
- **[Breaking change]** Optimized exporting process - introduces breaking changes (see more)
- **[Breaking change]** The `DataTableBuilder` methods to add columns, filters, actions and exporters has changed definition - the `type` argument is now nullable to prepare for future implementation of type guessers
- **[Bugfix]** Fixed a bug in personalization form where changing the column visibility resulted in an exception
- **[Bugfix]** The `CollectionColumnType` now renders without spaces around separator
- **[Bugfix]** Default export data is now properly used within the export form 

Internally, the columns, filters and exporters are now utilizing the builder pattern similar to data tables.
Please note that this is a **breaking change** for applications using internal bundle classes!

For a list of all breaking changes and deprecations, see the [upgrade guide](../../../docs/upgrade-guide/0.14.md).

# 0.13

- **[Feature]** Batch actions ([see more](https://data-table-bundle.swroblewski.pl/features/actions/batch-actions/))
- **[Feature]** Improved DX with row actions ([see more](https://data-table-bundle.swroblewski.pl/features/actions/row-actions/))
- **[Feature]** Actions `visible` option ([see more](https://data-table-bundle.swroblewski.pl/reference/actions/types/action/#visible))
- **[Feature]** NumberColumnType with optional Intl integration ([see more](https://data-table-bundle.swroblewski.pl/reference/columns/types/number/))
- **[Feature]** MoneyColumnType with optional Intl integration ([see more](https://data-table-bundle.swroblewski.pl/reference/columns/types/money/))

Internally, the actions are now utilizing the builder pattern similar to data tables.
Please note that this is a **breaking change** for applications using internal bundle classes!
