# Query and data sources

Sort and paginate any data source through one small proxy query, then build the page view from its result set.

```mermaid
flowchart LR
    data["array / QueryBuilder / ProxyQueryInterface"] --> factory["DataTableFactory::createProxyQuery()"]
    factory --> query["ProxyQueryInterface"]
    query -- "sort() / paginate()" --> query
    query -- "getResult()" --> result["ResultSetInterface"]
    result --> pagination["PaginationFactoryInterface::create()"]
    pagination --> view["PaginationView"]
```

## Proxy query

`src/Query/ProxyQueryInterface.php` has three methods:

```php
public function sort(SortingData $sortingData): void;
public function paginate(PaginationData $paginationData): void;
public function getResult(): ResultSetInterface;
```

Filtering isn't on it. Filters change the query through their handlers, see [filters.md](filters.md).

`DataTableFactory::createProxyQuery()` turns the factory's `$data` into a proxy query:

1. `null` → the type's `createDefaultQuery($options)`, resolved up the parent chain by `ResolvedDataTableType::createDefaultQuery()`.
2. `ProxyQueryInterface` → used as is.
3. Anything else → the first `ProxyQueryFactoryInterface` whose `supports($data)` returns true creates it.
4. No factory matches → `UnexpectedTypeException`.

Factories are tagged `kreyu_data_table.proxy_query.factory` and reach `DataTableRegistry` through a `tagged_iterator` (`src/Resources/config/core.php`).
Autoconfiguration adds the tag to any `ProxyQueryFactoryInterface`.

| Data | Proxy query | Factory | `supports()` |
|------|-------------|---------|--------------|
| PHP array | `ArrayProxyQuery` | `ArrayProxyQueryFactory` | `is_array($data)` |
| Doctrine `QueryBuilder` | `DoctrineOrmProxyQuery` | `DoctrineOrmProxyQueryFactory` | `$data instanceof QueryBuilder` |

The Doctrine side lives in [bridges.md](bridges.md).

`src/Query/ArrayProxyQuery.php`:

- `sort()` restarts from the original array, `usort`s it over `SortingData::getColumns()` with PropertyAccess, then re-applies the last pagination.
- Columns whose direction is `null` are skipped in the comparison.
- `paginate()` slices the sorted array with `array_slice()` from `PaginationData::getOffset()`, `getPerPage()` items long.
- Pass `$totalItemCount` to the constructor for data that's already one page: `paginate()` then does nothing and the result reports that total.

`DataTable` keeps two copies of the query: `query` and `originalQuery`.
`sort()` and `paginate()` apply to both.
`DataTable::applyFiltration()` replaces `query` with a clone of `originalQuery` and re-runs the filters, so sorting and pagination survive a new filter.

## Result set

`ResultSetInterface` (`src/Query/ResultSetInterface.php`) extends `IteratorAggregate` and `Countable`:

| Method | Returns |
|--------|---------|
| `getIterator()` | Items of the current page |
| `getBatches()` | Items split into batches; `ResultSet` defaults to one batch, the iterator |
| `getCurrentPageItemCount()` | Items on this page, or `null` |
| `getTotalItemCount()` | Items over all pages, or `null` |
| `getNextCursor()`, `getPreviousCursor()`, `hasNextPage()` | Keyset pagination state, see [pagination-keyset.md](pagination-keyset.md) |

`ResultSet` (`src/Query/ResultSet.php`):

- `getTotalItemCount()` falls back to the current page count and stores it.
- `count()` returns the current page count, else the total; with neither it throws `LogicException`.

Each backend counts its own way: `ArrayProxyQuery` with `count()`, Doctrine with a `Paginator` count query.

`DataTable::getItems()` walks `getBatches()` lazily and dispatches `PRE_BATCH` and `POST_BATCH` around each batch.
`DataTable::getResultSet()` caches the result until the next sort, paginate or filter.

## Pagination data

`PaginationData` (`src/Pagination/PaginationData.php`) holds the request:

| Field | Default | Meaning |
|-------|---------|---------|
| `page` | `PaginationInterface::DEFAULT_PAGE` = 1 | Page number, 1-based |
| `perPage` | `PaginationInterface::DEFAULT_PER_PAGE` = 25 | Items per page; `null` means all items |
| `cursor` | `null` | Keyset cursor from a signed link |
| `keyset` | `false` | Copied from the table's `keyset` option |
| `withoutCount` | `false` | Set when keyset runs without a count query |

`getOffset()` returns `perPage * (page - 1)`, or 0 when `perPage` is `null`.
`DataTable::export()` uses `perPage: null` for the "include all" strategy.

Nothing in `src/` calls `PaginationData::fromArray()`. Without `perPage` it returns `null` (all items), not 25.

## Paginating

`DataTable::paginate()` does nothing when pagination is disabled. Otherwise it:

1. Dispatches `PRE_PAGINATE`; a listener can swap the data.
2. Copies `keyset` and `withoutCount` from the config onto the data.
3. Calls `paginate()` on `query` and `originalQuery`.
4. Persists a clone without the cursor, if `$persistence` is true and pagination persistence is on.
5. Stores the data and clears the cached `Pagination` and result set.
6. Dispatches `POST_PAGINATE`.

`HttpFoundationRequestHandler::paginate()` builds the data from the query string:

- No page parameter → nothing happens, even when the per-page parameter is set.
- Missing per-page → `getDefaultPaginationData()`'s `perPage`, else 25.
- Per-page outside a non-empty `per_page_choices` → the same default.
- Page below 1 → 1.
- The cursor is read only from a URL that `UriSigner` accepts, see [pagination-keyset.md](pagination-keyset.md).

## Pagination view model

`DataTable::getPagination()` throws `RuntimeException` when pagination is disabled; otherwise it caches `DataTable::createPagination()`, which:

1. Reads the result set and requires a current page count.
2. Requires a total count, unless keyset skips the count.
3. Builds a `PaginationContext` from the pagination data, the result set and the `page_visible_range` option.
4. Calls the config's `PaginationFactoryInterface`, or `new PaginationFactory()` when none is set.
5. On `CurrentPageOutOfRangeException`, sets page 1, drops the cursor, re-paginates without persistence and tries again.

`PaginationFactory::create()` returns `new Pagination(...)` and lets the exception through.
**Custom factories must let `CurrentPageOutOfRangeException` through**, or the reset to page 1 never happens.

`Pagination::__construct()` throws `CurrentPageOutOfRangeException` when the total is above 0 and the page is below 1 or above the page count.
With a `null` total, it skips that check.

`Pagination` (`src/Pagination/Pagination.php`) computes the rest:

- `getPageCount()` is `ceil(total / perPage)`, 1 when `perPage` is below 1 or `null`, and `null` when the total is `null`.
- `hasNextPage()` uses the result set's `hasNextPage()` when it's known, else compares with the page count.
- `getCurrentPageFirstItemIndex()` and `getCurrentPageLastItemIndex()` are 1-based.
- `getNextPageCursor()` and `getPreviousPageCursor()` pass the result set's cursors through.

The visible page window isn't `current ± range`. It shifts left near the last page:

```php
$leftSideAddition = max($range - ($pageCount - $current), 0);
$first = max($current - $range - $leftSideAddition, 1);
$last = min($first + $range * 2, $pageCount);
```

With 25 pages and range 3: page 10 shows 7–13, page 1 shows 1–7, page 25 shows 19–25.
Range 0 shows only the current page.
Without a page count, both ends are the current page.

`PaginationView` (`src/Pagination/PaginationView.php`) copies all of this into `vars` for the templates.
`PaginationUrlGenerator` builds page links and signs the ones that carry a cursor.

### Configuration

| Setting | Default | Read by |
|---------|---------|---------|
| `pagination_factory` option | `kreyu_data_table.defaults.pagination.pagination_factory` = `kreyu_data_table.pagination.factory` | `DataTableType::buildDataTable()` → `DataTableConfigBuilder::setPaginationFactory()` |
| `page_visible_range` option | `kreyu_data_table.defaults.pagination.page_visible_range` = 3 | `DataTable::createPagination()` through `getOption()` |

- `kreyu_data_table.pagination.factory` is `PaginationFactory`, aliased as `PaginationFactoryInterface` (`src/Resources/config/pagination.php`).
- `KreyuDataTableExtension` turns the configured service id into a reference.
- `page_visible_range` must be an int of 0 or more; `Pagination::SIDE_PAGE_LIMIT` (3) is the constructor default.
- `setPaginationFactory()` throws once the config is locked.

## Sorting data

`SortingColumnData` (`src/Sorting/SortingColumnData.php`) holds one sorted column:

- `name`.
- `direction`: `?\SortDirection`, the PHP 8.6 global enum, from `symfony/polyfill-php86` on older PHP. `null` means "none".
- `setDirection()` accepts `'asc'`, `'desc'` and `'none'` in any case, `\SortDirection`, Doctrine `Order` or `null`.
- `getDirectionValue()` returns `'asc'`, `'desc'` or `'none'` for URLs and templates.
- `propertyPath`: lazy, defaults to a `PropertyPath` of the name.

`SortingData` (`src/Sorting/SortingData.php`) is an ordered map of these, keyed by name, so several columns sort at once.
`SortingData::fromArray()` accepts `SortingColumnData` objects, nested arrays and `name => direction` pairs.
It drops entries that fail validation instead of throwing.

## Sorting

`DataTable::sort()` does nothing when sorting is disabled. Otherwise it:

1. Dispatches `PRE_SORT`; a listener can swap the data.
2. `SortingData::removeRedundantColumns()` drops unknown and non-sortable columns.
3. `SortingData::ensureValidPropertyPaths()` sets each column's `getSortPropertyPath()`.
4. `DataTable::createQuerySortingData()` prepends a `__group_by` column when `group_by` is a property path. It sorts ascending, or in the user's direction for that path.
5. Calls `sort()` on `query` and `originalQuery`.
6. Persists the data without `__group_by`, if `$persistence` is true and sorting persistence is on.
7. Stores the data and clears the cached `Pagination` and result set.
8. Dispatches `POST_SORT`.

The page number stays as it was.

`HttpFoundationRequestHandler::sort()` passes the sort parameter's array to `SortingData::fromArray()` and skips a missing or empty one.

## State sourcing

`DataTable::initialize()` runs once, from `createView()` or `createExportView()`, after the request is handled.
It fills in only what the request didn't set, applied with `persistence: false`:

| State | Source, first match wins |
|-------|--------------------------|
| Pagination | Persisted data, if pagination persistence is on → `getDefaultPaginationData()` → `new PaginationData()` |
| Sorting | Persisted data, if sorting persistence is on → `getDefaultSortingData()` → empty `SortingData` when `group_by` is a property path → none |

Set the defaults with the builder's `setDefaultPaginationData()` and `setDefaultSortingData()`.

Pagination applies before sorting. See [core-data-table.md](core-data-table.md) and [persistence.md](persistence.md).

## Gotchas

| Don't | What happens |
|-------|--------------|
| Add filter methods to `ProxyQueryInterface` | Filters already change the query through handlers; the interface stays at three methods. |
| Write a proxy query without a deep `__clone()` | `DataTableBuilder` and filtration clone the query; a shared inner builder leaks filters across copies. |
| Call `$query->sort()` directly | You skip `removeRedundantColumns()` and `ensureValidPropertyPaths()`, so request data reaches the query unchecked. |
| Compare `getDirection()` with `'asc'` | It returns `\SortDirection` or `null`. Use `getDirectionValue()` for strings. |
| Expect sorting or filtering to go back to page 1 | The page stays; only an out-of-range page resets, inside `createPagination()`. |
| Send only the per-page parameter | `HttpFoundationRequestHandler::paginate()` ignores it without a page parameter. |
| Catch `CurrentPageOutOfRangeException` in a pagination factory | `createPagination()` never resets to page 1. |
| Paginate an `ArrayProxyQuery` built with `$totalItemCount` | `paginate()` does nothing; the array must already be the page. |

## Errors

| Condition | Exception | Where |
|-----------|-----------|-------|
| No proxy query factory supports the data | `UnexpectedTypeException` | `DataTableFactory::createProxyQuery()` |
| No data and no default query | `BadMethodCallException` | `DataTableBuilder::getDataTable()` |
| Tagged service isn't a `ProxyQueryFactoryInterface` | `UnexpectedTypeException` | `DataTableRegistry::setProxyQueryFactories()` |
| `ArrayProxyQueryFactory::create()` gets a non-array | `UnexpectedTypeException` | `ArrayProxyQueryFactory::create()` |
| Result set has neither page count nor total | `LogicException` | `ResultSet::count()` |
| Pagination is disabled | `RuntimeException` | `DataTable::getPagination()` |
| Result set has no current page count | `RuntimeException` | `DataTable::createPagination()` |
| Result set has no total and the count isn't skipped | `RuntimeException` | `DataTable::createPagination()` |
| Page out of range with items | `CurrentPageOutOfRangeException`, caught and reset to page 1 | `Pagination::__construct()`, `DataTable::createPagination()` |
| Invalid sort direction | `InvalidArgumentException` | `SortingColumnData::setDirection()` |
| Invalid sort direction in `fromArray()` | `InvalidOptionsException`, dropped by `SortingData::fromArray()` | `SortingColumnData::fromArray()` |
| Non-column passed for sort validation | `UnexpectedTypeException` | `SortingData::removeRedundantColumns()` |
| Page below 1 or per-page below 1 | `InvalidOptionsException` | `PaginationData::fromArray()` |
| Page missing | `TypeError` from the `int` allowed-values closure | `PaginationData::fromArray()` |
| `pagination_factory` isn't `null` or a `PaginationFactoryInterface` | `InvalidOptionsException` | `DataTableType::configureOptions()` |
| `page_visible_range` isn't an int of 0 or more | `InvalidOptionsException` | `DataTableType::configureOptions()` |

## Tests

| Invariant | Test file |
|-----------|-----------|
| Array sort and paginate in either order; pre-paginated data | `tests/Unit/Query/ArrayProxyQueryTest.php` |
| Array factory `supports()` | `tests/Unit/Query/ArrayProxyQueryFactoryTest.php` |
| Total falls back to page count; `count()` | `tests/Unit/Query/ResultSetTest.php` |
| Page count, window, item indexes, out-of-range throw, visible range | `tests/Unit/Pagination/PaginationTest.php` |
| Factory lets out-of-range through | `tests/Unit/Pagination/PaginationFactoryTest.php` |
| Custom `pagination_factory` is used | `tests/Unit/Type/DataTableTypeTest.php` |
| Page links keep route and query parameters | `tests/Unit/Pagination/PaginationUrlGeneratorTest.php` |
| Factory selection, passed-in proxy query, type default query | `tests/Unit/DataTableFactoryTest.php` |
| Malformed sort entries dropped; per-page fallback; signed cursor | `tests/Unit/Request/HttpFoundationRequestHandlerTest.php` |
| Filtering after sorting keeps the sort | `tests/Unit/DataTableTest.php` |
| Doctrine proxy query, result set, paginator | `tests/Unit/Bridge/Doctrine/Orm/Query/`, `tests/Unit/Bridge/Doctrine/Orm/Paginator/PaginatorFactoryTest.php` |

No test covers the reset to page 1 in `DataTable::createPagination()`.

## Related

- [core-data-table.md](core-data-table.md)
- [filters.md](filters.md)
- [bridges.md](bridges.md)
- [persistence.md](persistence.md)
- [pagination-keyset.md](pagination-keyset.md)
