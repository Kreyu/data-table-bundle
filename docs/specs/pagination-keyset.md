# Keyset pagination

Doctrine ORM tables page by the last row's sort values instead of `OFFSET`, so deep pages and full exports stay fast.

## Configuration

Turn it on per table. Both options default to `false` (`DataTableType::configureOptions()` in `src/Type/DataTableType.php`):

```php
$resolver->setDefaults([
    'keyset' => true,                     // order by the identifier
    // 'keyset' => ['createdAt', 'id'],   // or by these fields, last one unique
    'keyset_without_count' => true,       // skip the COUNT query
]);
```

| Option | Default | Meaning |
|--------|---------|---------|
| `keyset` | `false` | `true` orders by the single identifier. A non-empty `string[]` orders by those entity fields. |
| `keyset_without_count` | `false` | Skips the COUNT query. It only applies while `keyset` isn't `false` (`DataTable::isCountSkipped()`). |

- `DataTableConfigBuilder::setKeyset()` and `setKeysetWithoutCount()` store them.
- `DataTableConfigInterface::getKeyset()` and `isKeysetWithoutCount()` read them.
- The option resolver rejects an empty array and runs `array_values()` on a list.
- The cursor travels in the `cursor_<table name>` query parameter (`DataTableConfigInterface::CURSOR_PARAMETER`, `getCursorParameterName()`).
- Rename it with the `cursor` key of `parameter_names`, per table or under `defaults.parameter_names` in bundle config (`src/DependencyInjection/Configuration.php`).
- The view gets the name as the `cursor_parameter_name` var (`DataTableType::buildView()`).

Only the Doctrine bridge reads the keyset settings. `ArrayProxyQuery` and custom proxy queries ignore them and keep offset paging.

## Request flow

```mermaid
flowchart TD
    A[Signed next/prev link] --> B[HttpFoundationRequestHandler::paginate]
    B -->|valid signature| C[PaginationData cursor set]
    B -->|missing, edited or expired signature| D[PaginationData cursor null]
    C --> E[DataTable::paginate]
    D --> E
    E -->|setKeyset, setWithoutCount| F[DoctrineOrmProxyQuery::paginate]
    F --> G[DoctrineOrmProxyQuery::getResult]
    G --> H{keyset false?}
    H -->|yes| O[OffsetPaginator]
    H -->|no| I[createKeysetQueryBuilder]
    I --> J{isKeysetEligible?}
    J -->|no| O
    J -->|yes| K{perPage null?}
    K -->|yes, export all| L[CursorPaginator batches of batchSize]
    K -->|no| M{no cursor and page > 1?}
    M -->|yes, page jump| O
    M -->|no| N[CursorPaginator page]
    N --> P[ResultSet with next/previous cursor]
    P --> Q[DataTable::createPagination]
    Q --> R[PaginationView vars next_page_cursor, previous_page_cursor]
    R --> S[PaginationUrlGenerator signs the next/prev links]
```

1. `HttpFoundationRequestHandler::paginate()` builds `PaginationData` from the page and per-page parameters.
2. `HttpFoundationRequestHandler::getSignedCursor()` reads the cursor only when `UriSigner::checkRequest()` passes. Otherwise the cursor is `null`.
3. `DataTable::paginate()` copies `getKeyset()` and the without-count flag onto `PaginationData` (`setKeyset()`, `setWithoutCount()`), then passes it to both `query` and `originalQuery`.
4. `DoctrineOrmProxyQuery::paginate()` still sets offset and limit on the query builder, and keeps page, cursor, keyset and without-count for `getResult()`.
5. `DoctrineOrmProxyQuery::getKeysetResult()` picks the path shown above.
6. `DataTable::createPagination()` passes the result set's cursors and `hasNextPage()` through `PaginationContext` to `PaginationFactory`, which builds `Pagination`.
7. `PaginationView` exposes them as `next_page_cursor` and `previous_page_cursor`.

## Ordering

The cursor needs a total order: no two rows may share every sort value. `DoctrineOrmProxyQuery::createKeysetQueryBuilder()` works on a clone of the query builder:

1. The query must have a root alias and root entity, or it throws.
2. If the current ORDER BY already contains a unique, non-nullable root field (identifier or `unique` column), it changes nothing.
3. Otherwise it appends each keyset column the ORDER BY doesn't have yet, ascending.
4. If the last ordered field still isn't unique, it appends the identifier, ascending.

`DoctrineOrmProxyQuery::getKeysetColumns()` validates the `keyset` option before step 2, whatever the current sort:

- `keyset: true` needs a single identifier of type `integer`, `smallint`, `bigint` or `ulid`, or a property typed `UuidV7`, `UuidV6` or `Ulid`. Plain UUIDs (v4) throw.
- `keyset: [...]` needs every listed name to be a non-nullable field of the root entity.
- A composite identifier throws whenever the identifier has to be used.

## Eligibility

Nothing to do unless a keyset table falls back to `OFFSET` unexpectedly. `DoctrineOrmProxyQuery::isKeysetEligible()` sends the query down the offset path when any of these hold:

- Hydration mode isn't `HYDRATE_OBJECT`.
- The query has no ORDER BY.
- The FROM clause declares more than one root. Joins on the root are fine.
- A SELECT expression is neither an alias nor a `HIDDEN` result.
- An ORDER BY item isn't a non-nullable field of the root alias, e.g. a nullable column or a joined entity's column.

The fallback is silent: no exception, no log.

## Paging paths

| Situation | Path | Count |
|-----------|------|-------|
| Page 1, no cursor | `CursorPaginator` from the start | COUNT unless without-count |
| Signed next or previous link | `CursorPaginator` from the cursor | COUNT unless without-count |
| Page above 1 without a cursor (page number, "last", persisted page, expired link) | `OffsetPaginator` | COUNT, or one extra row when without-count |
| `perPage` is `null` (export of all rows) | `CursorPaginator` batches of `getBatchSize()` (5000) | No total |
| Not eligible | `OffsetPaginator` | Same as the offset paging |

- `PaginatorFactory::createCursorPaginator()` (`src/Bridge/Doctrine/Orm/Paginator/PaginatorFactory.php`) builds Doctrine's `CursorPaginator` with the page size, the duplicate-row flag for fetch-joined collections and the output-walker setting.
- `DoctrineOrmProxyQuery::paginateFromCursor()` catches Doctrine's `InvalidCursor` and loads the first page instead.
- `DoctrineOrmResultSetFactory::createFromCursorPage()` returns the page's items, the total (only when counted), `hasNextPage`, and the next and previous cursor strings. Both cursors are `null` on an empty page, and each is `null` when that direction has no page.
- `DoctrineOrmResultSetFactory::createFromCursorBatches()` walks the batches by following each batch's next cursor and reuses the prefetched first batch.
- `DoctrineOrmResultSetFactory::create()` with `withCount: false` fetches one extra row to work out `hasNextPage`.

Doctrine's `CursorPage::getTotalCount()` runs the COUNT lazily. Counted keyset pages still issue it, because `createFromCursorPage()` asks for it.

## Without count

With `keyset_without_count`, `DataTable::createPagination()` passes `totalItemCount: null`, but only when the result set knows `hasNextPage()`. Otherwise it falls back to the result set's total.

`Pagination` (`src/Pagination/Pagination.php`) then:

- returns `null` from `getPageCount()`
- takes `hasNextPage()` from the result set
- skips the out-of-range check
- reports the current page as both the first and last visible page number

`base.html.twig` renders the controls when there's a previous or next page, skips page numbers and the "last" link, and the counter drops "of N".

## Cursor links

`PaginationUrlGenerator::generate()` (`src/Pagination/PaginationUrlGenerator.php`) adds a cursor only to links for the current page ± 1:

- next page → `next_page_cursor`
- previous page → `previous_page_cursor`, except page 1, which gets no cursor
- any other page → plain `?page=N` link

Links with a cursor are absolute and signed by the `kreyu_data_table.pagination.uri_signer` service (`src/Resources/config/pagination.php`):

- secret: `%kernel.secret%.kreyu_data_table.pagination`
- hash parameter: `_kreyu_hash` (`PaginationUrlGenerator::SIGNATURE_HASH_PARAMETER`)
- expiry parameter: `_kreyu_expiration` (`SIGNATURE_EXPIRATION_PARAMETER`)
- lifetime: one day (`CURSOR_LINK_LIFETIME = 'P1D'`)

The cursor itself is Doctrine's base64url-encoded JSON of the boundary row's sort values. It's readable, so the signature is what stops users from editing it.

`UrlQueryParametersResolver::resolve()` (`src/Request/UrlQueryParametersResolver.php`) strips the cursor and both signature parameters from the current query. Sort, filter and other generated URLs never carry a stale cursor.

## Persistence and resets

- `DataTable::paginate()` persists a clone with the cursor set to `null`. Only page and per-page survive the request.
- `CurrentPageOutOfRangeException` in `DataTable::createPagination()` resets the page to 1, drops the cursor and paginates again without persisting.
- `DataTable::sort()` and `DataTable::filter()` don't touch the cursor themselves. The links that trigger them carry none, and `HttpFoundationRequestHandler::handleRequest()` paginates after filtering and sorting.

## Gotchas

| Don't | What happens |
|-------|--------------|
| Set `keyset: true` on an entity with a plain UUID or composite identifier | `LogicException` on the first result fetch, even if the current sort is already unique. |
| List a nullable or unknown field in `keyset` | `LogicException` on the first result fetch. |
| Sort a keyset table by a nullable or joined column | The whole query silently pages with `OFFSET`. |
| Use array or scalar hydration with keyset | The query silently pages with `OFFSET`. |
| Expect page-number, "last" or persisted-page jumps to use keyset | Any page above 1 without a cursor runs `OFFSET`, and its next/prev links carry no cursor either. Keyset resumes from page 1 or a cursor link. |
| Expect the cursor to survive a reload after a day | The signature expires, the cursor is dropped and the page loads via `OFFSET`. |
| Build `PaginationUrlGenerator` or `HttpFoundationRequestHandler` without a `UriSigner` | No link gets a cursor and no request reads one, so only page 1 uses keyset. |
| Expect a total with `keyset_without_count` | `total_item_count` and `page_count` are `null`, and there's no "last" link. |
| Expect keyset on `ArrayProxyQuery` | It ignores the option and slices with offsets. |

<!-- UNVERIFIED: whether Doctrine's CursorPaginator throws InvalidCursor or silently mismatches when a signed cursor was built for a different ORDER BY (e.g. a sort persisted from another tab). -->

## Errors

| Condition | Exception | Where |
|-----------|-----------|-------|
| Query has no root alias or root entity | `LogicException` "Keyset pagination requires a root entity in the query." | `DoctrineOrmProxyQuery::createKeysetQueryBuilder()` |
| `keyset: true` with an identifier of an unsortable type | `LogicException` | `DoctrineOrmProxyQuery::getKeysetColumns()` |
| `keyset` lists a field that isn't a non-nullable field of the root entity | `LogicException` | `DoctrineOrmProxyQuery::getKeysetColumns()` |
| The identifier is needed but composite | `LogicException` | `DoctrineOrmProxyQuery::getIdentifierFieldName()` |
| `keyset` is `[]` or not `bool`/`string[]` | `InvalidOptionsException` | `DataTableType::configureOptions()` |
| Signed cursor Doctrine can't decode | None: the first page loads | `DoctrineOrmProxyQuery::paginateFromCursor()` |
| Missing, edited or expired signature | None: the cursor is dropped | `HttpFoundationRequestHandler::getSignedCursor()` |

## Tests

| Invariant | Test file |
|-----------|-----------|
| Next and previous cursors return the neighbouring page in order | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryKeysetTest.php` |
| Tie-breaker neither skips nor repeats rows with equal sort values | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryKeysetTest.php` |
| Integer identifiers work, plain UUID identifiers throw | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryKeysetTest.php` |
| Without count runs no COUNT query and detects the last page | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryKeysetTest.php` |
| Nullable sort column and array hydration take the offset path | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryKeysetTest.php` |
| Sort by a unique column appends no keyset columns | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryKeysetTest.php` |
| Export of all rows returns every row once, in batches | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryKeysetTest.php` |
| Without-count next page renders page 2; clearing the entity manager after each export batch keeps one batch managed | `tests/Unit/Bridge/Doctrine/Orm/DataTableKeysetWithoutCountTest.php` |
| Signed next-page link sets the cursor, an edited one drops it | `tests/Unit/Request/HttpFoundationRequestHandlerTest.php` |
| Sort URLs drop the cursor and signature parameters | `tests/Unit/Column/ColumnSortUrlGeneratorTest.php` |

## Related

- [query-and-data-sources.md](query-and-data-sources.md)
- [bridges.md](bridges.md)
- [core-data-table.md](core-data-table.md)
- [persistence.md](persistence.md)
- [exporters.md](exporters.md)
