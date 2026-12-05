# Core data table

`DataTable` is the runtime that applies sorting, filtering, pagination and personalization to a query and turns it into a `DataTableView`; this page covers it with its builder, config, factory, request handling, views, events and controller helpers.

It maps onto Symfony Form: `DataTableBuilder` → `DataTable` is `FormBuilder` → `Form`, `DataTableView` is `FormView`.
Shared type machinery (registry, resolved types, extensions) is in [type-system.md](type-system.md).

## Lifecycle

```mermaid
flowchart TD
    factory[DataTableFactory::createNamedBuilder] --> build[type->buildDataTable]
    build --> get[DataTableBuilder::getDataTable]
    get --> handle[DataTable::handleRequest]
    handle --> view[DataTable::createView]
    view --> init[DataTable::initialize]
    init --> buildView[DataTableType::buildView]
    handle -.->|isExporting| export[DataTable::export]
```

| Stage | Entry | What happens |
|-------|-------|--------------|
| Create | `DataTableFactory::createNamedBuilder()` | Resolves the type, creates the builder, wraps the data in a proxy query, then runs `buildDataTable()` down the type chain. |
| Assemble | `DataTableBuilder::getDataTable()` | Builds `DataTable` with a clone of the query and a locked config, auto-adds components, then resolves every deferred column, filter, action and exporter. |
| Handle request | `DataTable::handleRequest()` | Passes the request to the config's `RequestHandlerInterface`. |
| Initialize | `DataTable::initialize()` | Applies initial pagination, sorting, filtration and personalization, each without writing persistence. Runs once. |
| Build view | `DataTable::createView()` | Initializes if needed, then calls the type's `createView()` and `buildView()`. |
| Export | `DataTable::export()` | Exports a clone of the table; see [exporters.md](exporters.md). |

`DataTableFactory::createBuilder()` names the table after the type's `getName()`.
`DataTableFactory::createProxyQuery()` passes a `ProxyQueryInterface` through, else asks each registered proxy query factory `supports()`; see [query-and-data-sources.md](query-and-data-sources.md).
Null data falls back to the type's `createDefaultQuery()`; if that is null too, the builder has no query and `getDataTable()` throws.

## Builder and config

`DataTableBuilderInterface` extends `DataTableConfigBuilderInterface` and adds `create*`, `add*`, `get*`, `has*` and `remove*` for columns, filters, actions, batch actions, row actions and exporters.
`add*()` with a name stores type and options; the component is built only when `get*()` or `getDataTable()` asks for it.

`DataTableBuilder::getDataTable()` in `src/DataTableBuilder.php` assembles in this order:

1. Calls `getDataTableConfig()`, which validates parameter names and returns a locked clone of the config.
2. Prepends the `__batch` checkbox column (priority `1000`) when batch actions exist, auto-adding is on and no `__batch` column is defined.
3. Appends the `__actions` column when row actions exist, auto-adding is on and no `__actions` column is defined. It keeps the default priority `0`.
4. Adds the `__search` filter with the search handler when a handler is set, auto-adding is on and no `__search` filter is defined.
5. Adds columns, then filters, then one header filter per column with a `filter` option (named after the column, `query_path` taken from a string `property_path`), then actions, batch actions, row actions and exporters.

| Constant on `DataTableBuilderInterface` | Value |
|-----------------------------------------|-------|
| `BATCH_CHECKBOX_COLUMN_NAME` | `__batch` |
| `BATCH_CHECKBOX_COLUMN_PRIORITY` | `1000` |
| `ACTIONS_COLUMN_NAME` | `__actions` |
| `SEARCH_FILTER_NAME` | `__search` |

`ACTIONS_COLUMN_PRIORITY` (`-1`) is deprecated and unused.

`DataTableType::buildDataTable()` in `src/Type/DataTableType.php` copies each non-null table option to its config setter.
`DataTableConfigInterface` exposes:

- Identity: `getName()`, `getType()`, `getOptions()`, `getOption()`, `getThemes()`, `getFormThemes()`, attributes for the table, header row and value rows.
- Factories: column, filter, action, exporter, plus the filtration, personalization and export form factories and `getPaginationFactory()`.
- Feature flags with persistence adapter, subject provider and default data for pagination, sorting, filtration and personalization; `isSortingClearable()`; exporting flag and default export data.
- `getColumnVisibilityGroups()`: group name → label.
- `getKeyset()` (false, true or a list of property paths) and `isKeysetWithoutCount()`; see [pagination-keyset.md](pagination-keyset.md).
- `getGroupBy()`: null, a property path or a callable.
- `getRequestHandler()`, `getLabelStrategy()`, `isAsync()`, `getAsyncLoading()`.
- One `get*ParameterName()` per request parameter.

`getLabelStrategy()` falls back to `SentenceLabelStrategy`. `ColumnType`, `FilterType` and `ActionType` ask it for the default label with a `LabelContext` case.
`getEventDispatcher()` wraps the dispatcher in `ImmutableEventDispatcher`; register listeners through the builder's `addEventListener()` and `addEventSubscriber()`.
`getDataTableConfig()` returns a locked clone; setters on it throw through `LockableBuilderTrait::ensureNotLocked()`.

## Public contract

`DataTableInterface` in `src/DataTableInterface.php`, generic over `TData`:

- Components: `getColumns()` sorted by priority (personalized priority when personalization is on), `getVisibleColumns()`, `getHiddenColumns()`, `getExportableColumns()`, and `get/has/add/remove` for columns, filters, actions, batch actions, row actions and exporters.
- Operations: `sort()`, `filter()`, `paginate()`, `personalize()`, `export(?ExportData): ExportFile`.
- State: get/set for sorting, pagination, filtration, personalization and export data; `get/setFiltrationForm()`; `get/setColumnVisibilityGroup()`.
- Data: `getItems()` and `getPagination()`.
- Forms: `createFiltrationFormBuilder()`, `createPersonalizationFormBuilder(?DataTableView)`, `createExportFormBuilder(?DataTableView)`.
- Rendering: `initialize()`, `handleRequest()`, `createView()`, `createExportView()`, `isExporting()`, `hasActiveFilters()`.
- Turbo and async: `setTurboFrameId()`, `getTurboFrameId()`, `isRequestFromTurboFrame()`, `isDeferred()`.

`DataTable` adds a `bool $persistence = true` argument to `sort()`, `filter()`, `paginate()` and `personalize()`.

## Operations

Each operation in `src/DataTable.php` returns early when its feature is off, dispatches a PRE event whose payload listeners can replace, applies the payload, writes persistence when `$persistence` is true and persistence is on, then dispatches the POST event.

- `paginate()` sets keyset and without-count flags on the data, then paginates both the query and the unfiltered `originalQuery`. Persisted pagination data has its cursor removed.
- `sort()` drops sorting columns the table lacks, fixes property paths, then sorts both queries. A string `group_by` prepends a `__group_by` sorting column ascending, or in the direction of a sorting column with the same path (`DataTable::createQuerySortingData()`).
- `filter()` clears the stored filtration form, restores `query` from `originalQuery`, then applies each filter that has a value. Filters never stack across calls.
- `personalize()` adds missing columns and drops unknown ones from the data.
- `sort()`, `filter()` and `paginate()` drop the cached result set and pagination; the page number stays.

`initialize()` picks each initial value in this order: persisted data, then the config default, then a fallback.

| Feature | Fallback |
|---------|----------|
| Pagination | `new PaginationData()` |
| Sorting | Empty `SortingData` when `group_by` is a property path, else none |
| Filtration | `FiltrationData::fromDataTable()`, with missing filters appended |
| Personalization | `PersonalizationData::fromDataTable()` |

Persistence is skipped when the subject provider throws `PersistenceSubjectNotFoundException`; see [persistence.md](persistence.md).

`getItems()` runs the query once, caches the result set until the next operation, and returns a `RewindableGeneratorIterator` over its batches; `PRE_BATCH` and `POST_BATCH` fire around each batch.
`getPagination()` builds pagination through the configured factory, or `PaginationFactory`. When the page is out of range (`CurrentPageOutOfRangeException`), it resets to page 1 without persistence and builds again.

Column visibility: personalization (when on and the column is personalizable) overrides the column's `visible` option.
Columns that list `column_visibility_groups` show only while the current group is one of them. The current group defaults to the first defined group.

## Async loading

With `async` on, `isDeferred()` is true until the request's `Turbo-Frame` header equals `getTurboFrameId()`, which is `kreyu_data_table_<name>`.

- Deferred view: `valueRows` is empty, `pagination` is null, form views are skipped and the query never runs.
- `base.html.twig` renders a `<turbo-frame>` with `src` set to the current URI and `loading` set to `async_loading` (`lazy` or `eager`), plus the `async_placeholder` block.
- The frame's own request carries the header, so `handleRequest()` sets the frame id and the table renders in full.

## Request handling

`HttpFoundationRequestHandler::handle()` in `src/Request/HttpFoundationRequestHandler.php` is the only shipped handler and the default `request_handler`.
Null request → no-op. Anything other than a `Request` → `UnexpectedTypeException`.

`handleRequest()` runs these steps in order:

| Step | Reads | Does |
|------|-------|------|
| `filter()` | Filtration form | Valid → `DataTable::filter()`. Missing or invalid → stores the form with `setFiltrationForm()` so its errors render. |
| `sort()` | Sort parameter, array | Non-empty array → `sort(SortingData::fromArray())`. |
| `personalize()` | Personalization form | Valid → `DataTable::personalize()`. |
| `selectColumnVisibilityGroup()` | Column visibility group parameter | Defined group → `setColumnVisibilityGroup()`. Unknown values are ignored. |
| `paginate()` | Page, per-page and cursor parameters | Page present → `DataTable::paginate()`. |
| `export()` | Export form | Valid → `setExportData()` only. |
| `turbo()` | `Turbo-Frame` header | Present → `setTurboFrameId()`. |

- Filter, sort, personalize, paginate and export return early when their feature is off. Column visibility group and Turbo always run.
- Form steps read the parameter from the query string when present, else from the request body. `null`, `[]`, `''` and `'0'` count as not submitted.
- Sort, page, per-page, cursor and group read the query string only.
- Pagination is skipped when the page parameter is missing. Pages below 1 become 1.
- Per-page falls back to the default per-page (or `PaginationInterface::DEFAULT_PER_PAGE`) when missing or not in a non-empty `per_page_choices`. Minimum is 1.
- The cursor is read only when `UriSigner::checkRequest()` passes. The signer is `kreyu_data_table.pagination.uri_signer`, keyed on `%kernel.secret%`.

Other classes in `src/Request/`:

- `UrlQueryParametersResolver::resolve()` merges the current query string (minus signature and cursor parameters) recursively with the view's `url_query_parameters`.
- `AbstractUrlGenerator` is the base for `ColumnSortUrlGenerator` and `FilterClearUrlGenerator`. It generates URLs for the current `_route` with its `_route_params` and the resolved query.

## Parameter naming

`DataTableConfigBuilder::getParameterName()` returns `<prefix>_<table name>`, or the prefix alone when the name is empty.

| Key in `parameter_names` | Default prefix | Constant on `DataTableConfigInterface` |
|--------------------------|----------------|----------------------------------------|
| `page` | `page` | `PAGE_PARAMETER` |
| `per_page` | `limit` | `PER_PAGE_PARAMETER` |
| `sort` | `sort` | `SORT_PARAMETER` |
| `filtration` | `filter` | `FILTRATION_PARAMETER` |
| `personalization` | `personalization` | `PERSONALIZATION_PARAMETER` |
| `export` | `export` | `EXPORT_PARAMETER` |
| `column_visibility_group` | `column_visibility_group` | `COLUMN_VISIBILITY_GROUP_PARAMETER` |
| `cursor` | `cursor` | `CURSOR_PARAMETER` |

For a table named `product`, pagination uses `?page_product=2&limit_product=50`.

- The `parameter_names` table option overrides names per key, on top of bundle config `defaults.parameter_names`. `{name}` in a value becomes the table name.
- `setParameterNames()` rejects unknown keys.
- `getDataTableConfig()` rejects names that `FormConfigBuilder::isValidName()` refuses, and two keys resolving to the same name.

## Views

| View | File | Role |
|------|------|------|
| `DataTableView` | `src/DataTableView.php` | `vars`, `headerRow`, `nonPersonalizedHeaderRow`, `valueRows`, `pagination`, `filters`, `actions` |
| `HeaderRowView` | `src/HeaderRowView.php` | Header cells keyed by column name; `ArrayAccess`, iterable, countable |
| `ValueRowView` | `src/ValueRowView.php` | Row cells with `index`, `data` and `origin`; `vars.row_type` is `value`, `group_header` or `group_footer` |
| `RowIterator` | `src/RowIterator.php` | Wraps a generator factory and recreates the generator on `rewind()`, so rows iterate more than once |

`DataTableType::buildView()` sets:

- Option vars: `title`, `title_translation_parameters`, `translation_domain`, `per_page_choices`.
- Config vars: themes (with the base theme prepended), `form_themes`, `name`, async flags, feature flags, every `*_parameter_name`, `column_visibility_groups`.
- State vars: `turbo_frame_id`, `async_deferred`, `exporters`, `column_visibility_group`, active filter flags and count, `filtration_data`, `sorting_data`, `has_batch_actions`.
- Rows: the header row of visible columns, the header row of all columns, lazy value rows through `RowIterator`, the pagination view, filter, action and batch action views, `column_count`.
- When not deferred: `filtration_form`, `personalization_form` and `export_form` for enabled features, and `url_query_parameters` (filter values and operators, page, per-page, sort, column visibility group).

Filtration form view details:

- Header filters move out of the panel into `header_fields` and onto their column's header view as `filter_form`.
- Filter labels come from the filter views.
- After an invalid submission the stored form is reused so its errors show; otherwise a fresh form gets the current filtration data.

`group_by` inserts a `group_header` row before and a `group_footer` row after each run of rows with the same group value.
Group rows have null `data` and carry `group_value`, `group_label`, `group_label_has_time` and `group_rows`. Dates compare by timestamp with microseconds.

The `row_details` option adds a `row_details` var per row with an id, a URL or template path, and template vars.

`buildExportView()` uses `getExportableColumns()` only; see [exporters.md](exporters.md).

## Events

`DataTableEvents` in `src/Event/DataTableEvents.php` names the events. Every payload extends `DataTableEvent`, which carries the table.
`DataTable::dispatch()` skips events without listeners.

| Events | Fired by | Payload | Listeners can |
|--------|----------|---------|---------------|
| `PRE_INITIALIZE`, `POST_INITIALIZE` | `initialize()` | `DataTableEvent` | Read the table |
| `PRE_PAGINATE`, `POST_PAGINATE` | `paginate()` | `DataTablePaginationEvent` | `setPaginationData()` |
| `PRE_SORT`, `POST_SORT` | `sort()` | `DataTableSortingEvent` | `setSortingData()` |
| `PRE_FILTER`, `POST_FILTER` | `filter()` | `DataTableFiltrationEvent` | `setFiltrationData()` |
| `PRE_PERSONALIZE`, `POST_PERSONALIZE` | `personalize()` | `DataTablePersonalizationEvent` | `setPersonalizationData()` |
| `PRE_EXPORT` | `export()` | `DataTableExportEvent` | `setExportData()` |
| `POST_EXPORT` | `export()` | `DataTablePostExportEvent` | `setExportFile()` |
| `PRE_BATCH`, `POST_BATCH` | Iterating `getItems()` | `DataTableBatchEvent` | Read the batch with `getItems()` |

Setters on POST events have no effect on the operation. Export events carry the export clone, not the original table.

## Controller helpers

- `DataTableFactoryAwareTrait` in `src/DataTableFactoryAwareTrait.php` gives `createDataTable()`, `createNamedDataTable()`, `createDataTableBuilder()` and `createNamedDataTableBuilder()`. The factory comes in through `#[Required] setDataTableFactory()`.
- `DataTableTurboResponseTrait` in `src/DataTableTurboResponseTrait.php` gives `createDataTableTurboResponse()`, which renders `{{ data_table(view) }}` into a plain `Response` for a Turbo Frame request. Twig comes in through `#[Required] setTwig()`.

## Gotchas

| Don't | What happens |
|-------|--------------|
| Skip `handleRequest()` on an async table | The frame id is never set, so every request renders the deferred placeholder and the data never loads. |
| Expect the handler to send the export file | `HttpFoundationRequestHandler::export()` only calls `setExportData()`. The controller checks `isExporting()` and calls `export()`. |
| Expect `sort()` or `filter()` to go back to page 1 | The page number stays. Only an out-of-range page resets to 1, when `getPagination()` builds. |
| Call `getPagination()` or a form builder with the feature off | It throws `RuntimeException`. Check `getConfig()->is*Enabled()` first. |
| Combine a string `group_by` with sorting off | `sort()` returns early, so the `__group_by` sort never reaches the query. Rows must come grouped. |
| Write cells with `$row['x'] = …` | `offsetSet()` throws `\BadMethodCallException`. `unset()` works and removes the cell. |
| Put a cursor in an unsigned URL | The handler drops it and paginates by page number. |
| Send a per-page value outside `per_page_choices` | The handler uses the default per-page instead. |
| Pass `persistence: true` while applying initial data | It writes the defaults back to storage. `initialize()` passes false. |

## Errors

| Condition | Exception | Where |
|-----------|-----------|-------|
| No query on the builder | `BadMethodCallException` | `DataTableBuilder::getDataTable()` |
| Config builder changed after it was locked | `BadMethodCallException` | `LockableBuilderTrait::ensureNotLocked()` |
| Data no proxy query factory supports | `UnexpectedTypeException` | `DataTableFactory::createProxyQuery()` |
| Unknown `parameter_names` key | `InvalidArgumentException` | `DataTableConfigBuilder::setParameterNames()` |
| Invalid or duplicate resolved parameter name | `InvalidArgumentException` | `DataTableConfigBuilder::getDataTableConfig()` |
| Column header filter uses a search filter type | `LogicException` | `DataTableBuilder::addColumnFilters()` |
| Column header filter clashes with a filter of the same name | `LogicException` | `DataTableBuilder::addColumnFilters()` |
| `row_details` sets both or neither of `template_path` and `url` | `InvalidOptionsException` | `DataTableType::normalizeRowDetails()` |
| Missing component by name | `OutOfBoundsException` | `DataTable::getColumn()`, `getFilter()`, `getAction()`, `getBatchAction()`, `getRowAction()`, `getExporter()` |
| Undefined column visibility group | `InvalidArgumentException` | `DataTable::setColumnVisibilityGroup()` |
| No request handler configured | `RuntimeException` | `DataTable::handleRequest()` |
| Request is not an HttpFoundation `Request` | `UnexpectedTypeException` | `HttpFoundationRequestHandler::handle()` |
| Pagination off | `RuntimeException` | `DataTable::getPagination()` |
| Filtration, personalization or exporting off | `RuntimeException` | `DataTable::create*FormBuilder()`, `DataTable::export()` |
| No personalization or export form factory | `RuntimeException` | `DataTable::createPersonalizationFormBuilder()`, `createExportFormBuilder()` |
| Result set without current page count, or without total count when counting | `RuntimeException` | `DataTable::createPagination()` |
| Persistence on without adapter or subject provider | `RuntimeException` | `DataTable::getPersistenceAdapter()`, `getPersistenceSubject()` |
| Persisted data of the wrong class | `RuntimeException` | `DataTable::assertPersistenceDataClass()` |
| Page out of range | Handled: reset to page 1 | `DataTable::createPagination()` |
| No current request or no `_route` | `LogicException` | `AbstractUrlGenerator` |
| Controller trait without factory | `LogicException` | `DataTableFactoryAwareTrait` |
| Turbo response trait without Twig | `LogicException` | `DataTableTurboResponseTrait::createDataTableTurboResponse()` |

Export errors are listed in [exporters.md](exporters.md).

## Tests

| Invariant | Test file |
|-----------|-----------|
| Column order, visibility and exportability honour personalization and visibility groups | `tests/Unit/DataTableTest.php` |
| Filtering after sorting replaces filters and keeps sorting | `tests/Unit/DataTableTest.php` |
| Persistence is skipped without a subject | `tests/Unit/DataTableTest.php` |
| Builder resolves deferred components and auto-adds batch, actions and search | `tests/Unit/DataTableBuilderTest.php` |
| Config builder getters, immutable dispatcher, parameter name getters, locked config | `tests/Unit/DataTableConfigBuilderTest.php` |
| Factory names builders and picks the proxy query | `tests/Unit/DataTableFactoryTest.php` |
| Controller trait wiring and missing-factory error | `tests/Unit/DataTableFactoryAwareTraitTest.php` |
| Malformed sort, per-page fallback, signed and edited cursor links | `tests/Unit/Request/HttpFoundationRequestHandlerTest.php` |
| Async deferral, custom pagination factory, form themes, URL query parameters | `tests/Unit/Type/DataTableTypeTest.php` |
| Group rows appear where the group value changes and don't change the page size | `tests/Unit/Type/DataTableTypeGroupByTest.php` |
| Keyset without count and batch events | `tests/Unit/Bridge/Doctrine/Orm/DataTableKeysetWithoutCountTest.php` |
| Rewindable item iterator | `tests/Unit/Util/RewindableGeneratorIteratorTest.php` |
| Invalid filter value isn't applied and shows its error; header filters join the form | `tests/Integration/DataTableBundleIntegrationTest.php` |
| `TData` flows through controller helpers, events and views | `tests/Types/ControllerFlow.php`, `tests/Types/EventFlow.php`, `tests/Types/RowTypeFlow.php` |

## Related

- [architecture-overview.md](architecture-overview.md)
- [type-system.md](type-system.md)
- [query-and-data-sources.md](query-and-data-sources.md)
- [pagination-keyset.md](pagination-keyset.md)
- [persistence.md](persistence.md)
- [personalization.md](personalization.md)
- [exporters.md](exporters.md)
- [filters.md](filters.md)
- [columns.md](columns.md)
- [actions.md](actions.md)
- [infrastructure.md](infrastructure.md)
