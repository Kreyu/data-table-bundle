# Bridges

Plug Doctrine ORM in as a data source with filters, and OpenSpout or PhpSpreadsheet in as export formats. All three live in `src/Bridge/` and need no extra bundle.

## Shared shape

Nothing to do unless you add or change a bridge.

| Bridge | Root type | Parent of root | Library check | Services |
|--------|-----------|----------------|---------------|----------|
| Doctrine ORM | `DoctrineOrmFilterType` | `FilterType` | None; types fail on the first missing Doctrine class | `src/Resources/config/filtration.php`, `core.php` |
| OpenSpout | `OpenSpoutExporterType` | `ExporterType` | `OpenSpoutExporterType::configureOptions()` throws `LogicException` without `WriterInterface` | `src/Resources/config/exporter.php` |
| PhpSpreadsheet | `PhpSpreadsheetExporterType` | `ExporterType` | `PhpSpreadsheetExporterType::configureOptions()` throws `\LogicException` without `Spreadsheet` | `src/Resources/config/exporter.php` |

- Concrete bridge types point `getParent()` at their bridge's root type, and the root reaches the core root through `AbstractFilterType` or `AbstractExporterType`. They resolve through the same registry as core types.
- Bridge services are registered whether or not the library is installed. Types are tagged `kreyu_data_table.filter.type` or `kreyu_data_table.exporter.type`.
- Both exporter library checks name the `composer require` command in their message.
- Data-source bridges add a `ProxyQueryFactoryInterface` service tagged `kreyu_data_table.proxy_query.factory` (`core.php`).

## Doctrine ORM

### Proxy query

`DoctrineOrmProxyQueryFactory::create()` (`src/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryFactory.php`) accepts only a `QueryBuilder`. It wraps it in `DoctrineOrmProxyQuery` and injects the paginator factory, alias resolver and result set factory services from `core.php`.

`DoctrineOrmProxyQuery` (`src/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQuery.php`) implements `DoctrineOrmProxyQueryInterface`, which extends `ProxyQueryInterface`:

- `__call()` forwards unknown methods to the `QueryBuilder`. `__clone()` clones the `QueryBuilder` too.
- `sort()` resets the `orderBy` part, then calls `addOrderBy()` once per sorted column. It strips `?` from the property path and resolves it with the alias resolver. Columns without a direction are skipped.
- `paginate()` sets first and max results, and keeps page, cursor, `keyset` and without-count from `PaginationData` for `getResult()`.
- `getResult()` with `keyset` set to `false` builds an `OffsetPaginator` through `PaginatorFactory::create()` and a result set through `DoctrineOrmResultSetFactory::create()`. Any other `keyset` value goes down the [keyset](#keyset) path.
- `getUniqueParameterId()` returns a counter that grows by one per call; filter parameter names use it.
- Hints are copied onto the query. Hydration mode defaults to `HYDRATE_OBJECT`. Batch size defaults to 5000 and must be positive.

`AliasResolver::resolve()` (`src/Bridge/Doctrine/Orm/Query/AliasResolver.php`) prefixes a bare field with the root alias. Paths with a dot stay as they are, and so do names aliased in the `select` (`AS name`, `AS HIDDEN name`).

### Paginator factory

`PaginatorFactory` (`src/Bridge/Doctrine/Orm/Paginator/PaginatorFactory.php`) builds Doctrine's `OffsetPaginator` in `create()` and `CursorPaginator` in `createCursorPaginator()`:

- Fetch-join collection (offset) and the duplicates flag (cursor) are on only when the root entity has a single identifier and the query has joins.
- Queries without a root entity throw `\RuntimeException`.
- Queries without joins get `CountWalker::HINT_DISTINCT` set to `false`. The proxy query's hints are applied after that.
- Output walkers are turned off only when `canDisableOutputWalkers()` holds: no `HAVING`, no `GROUP BY`, one `FROM`, one identifier that isn't an association, and no `ORDER BY` on a joined alias (`hasOrderByAssociation()`). Otherwise Doctrine decides.

### Result sets

`DoctrineOrmResultSetFactory` (`src/Bridge/Doctrine/Orm/Query/DoctrineOrmResultSetFactory.php`) turns pages into `ResultSet`s:

| Method | Used for | Result |
|--------|----------|--------|
| `create()` with max results, counted | Offset page | One window; the total comes from the paginator. |
| `create()` with max results, uncounted | Offset page with keyset and without-count | Fetches one row more than the page to set `hasNextPage`; no total. |
| `create()` without max results | Export of all pages by offset | Windows of `batchSize` rows; the total comes from the first batch. |
| `createFromCursorPage()` | Keyset page | Items, next and previous cursor strings when the page has items, `hasNextPage`, and the total only when counted. |
| `createFromCursorBatches()` | Export of all pages by keyset | Cursor batches of `batchSize` rows; no total. |

- Batched results expose items and batches as `RewindableGeneratorIterator`s.
- The first batch, already fetched for the total, serves the first iteration. Later rewinds fetch it again.
- `create()` throws `\InvalidArgumentException` on a negative first result, and on a batch size below 1 when it batches.

### Keyset

The bridge side of keyset pagination sits in `DoctrineOrmProxyQuery::getResult()`. See [pagination-keyset.md](pagination-keyset.md) for the full flow: options, cursor signing, URLs and the view.

```mermaid
flowchart TD
    A[getResult] -->|keyset false| O[offset: create]
    A -->|keyset set| B[createKeysetQueryBuilder]
    B --> C{isKeysetEligible}
    C -->|no| O2[offset: create, count per without-count]
    C -->|yes| D{max results set?}
    D -->|no, export all| E[createCursorPaginator batchSize + createFromCursorBatches]
    D -->|yes| F{no cursor and page above 1?}
    F -->|yes, page-number jump| O2
    F -->|no| G[createCursorPaginator perPage + paginateFromCursor + createFromCursorPage]
```

1. `createKeysetQueryBuilder()` clones the `QueryBuilder` and completes the order:
   - If the sort already contains a unique, non-nullable root field, the order stays as is.
   - Otherwise it appends, ascending, each keyset field the sort doesn't use yet.
   - If the last ordered field still isn't unique, it appends the identifier.
2. `getKeysetColumns()` checks the `keyset` value:
   - `true` means the identifier. It must be a single field whose column type is `integer`, `smallint`, `bigint` or `ulid`, or whose property is typed `UuidV7`, `UuidV6` or `Ulid`.
   - A list must name non-nullable mapped fields of the root entity.
3. `isKeysetEligible()` sends the query down the offset path unless all of these hold: object hydration, one `FROM` with a root entity, only entity aliases or `HIDDEN` expressions in the `select`, and every `ORDER BY` item a non-nullable root field.
4. Without max results ("export all pages"), it reads cursor batches of `batchSize` rows.
5. A request without a cursor for a page other than 1 is a page-number jump and loads by offset.
6. Otherwise `paginateFromCursor()` reads the page after the cursor. Doctrine's `InvalidCursor` makes it load the first page.

Without-count comes from `PaginationData::isWithoutCount()`. Core sets it only when `keyset` is on (`DataTable::isCountSkipped()`), so the plain offset path always counts.

### Filter handler

`DoctrineOrmFilterHandler::handle()` (`src/Bridge/Doctrine/Orm/Filter/DoctrineOrmFilterHandler.php`) applies one filter:

1. Throws `UnexpectedTypeException` unless the query is a `DoctrineOrmProxyQueryInterface`.
2. Builds parameters with `ParameterFactory::create()`.
3. Dispatches `PRE_SET_PARAMETERS` (`PreSetParametersEvent`); listeners can replace the parameters.
4. Binds each parameter, with its type only when one was specified.
5. Builds the expression with `ExpressionFactory::create()`.
6. Dispatches `PRE_APPLY_EXPRESSION` (`PreApplyExpressionEvent`); listeners can replace the expression.
7. Calls `andWhere()` with the expression.

Events go to the filter's own dispatcher, and only when it has listeners. Names live in `DoctrineOrmFilterEvents` (`src/Bridge/Doctrine/Orm/Event/DoctrineOrmFilterEvents.php`): `kreyu_data_table.doctrine_orm.filter.pre_set_parameters` and `kreyu_data_table.doctrine_orm.filter.pre_apply_expression`.

### Parameters and expressions

`ParameterFactory::create()` (`src/Bridge/Doctrine/Orm/Filter/ParameterFactory/ParameterFactory.php`):

- Names the parameter `<filter name>_<unique id>`, with non-word characters in the filter name replaced by `_`.
- Takes the operator from the filter data, or the filter's default operator.
- `Between` creates `<name>_from` and `<name>_to`, keyed `from` and `to`, and skips a `null` side.
- Like operators escape `%`, `_` and `\` with `LikePattern::escape()`, then wrap the value: `%v%` for `Contains` and `NotContains`, `v%` for `StartsWith`, `%v` for `EndsWith`.
- Entities of one class with a single identifier are bound by identifier. A single entity binds its identifier with the identifier's type. A list or `Collection` binds the database-converted identifiers, as `ArrayParameterType::BINARY` when the type binds as binary.

`ExpressionFactory::create()` (`src/Bridge/Doctrine/Orm/Filter/ExpressionFactory/ExpressionFactory.php`):

- Resolves the filter's query path with the alias resolver.
- Maps `Equals`, `NotEquals`, `GreaterThan`, `GreaterThanEquals`, `LessThan`, `LessThanEquals`, `In` and `NotIn` to the matching `Expr` method.
- `Contains`, `StartsWith` and `EndsWith` become `like`, and `NotContains` becomes `notLike`. The right side is a `LikePattern`, which renders `ESCAPE '\'`.
- `Between` becomes `between` with both parameters.
- Throws `InvalidArgumentException` without parameters, or for `Between` without both `from` and `to`.

### Expression transformers

`DoctrineOrmFilterType` adds options `trim`, `lower`, `upper` (bool, default `false`) and `expression_transformers` (list of `ExpressionTransformerInterface`). Its `ApplyExpressionTransformers` subscriber runs them on `PRE_APPLY_EXPRESSION` in this order: trim, lower, upper, then the custom list.

- `TrimExpressionTransformer`, `LowerExpressionTransformer` and `UpperExpressionTransformer` extend `AbstractComparisonExpressionTransformer`. They wrap both sides of a `Comparison` in `TRIM`, `LOWER` or `UPPER`. Constructor flags turn off either side.
- Inside a `LikePattern` only the pattern gets wrapped, so `ESCAPE` stays outside the function.
- Expressions that aren't a `Comparison` throw `UnexpectedTypeException`.
- `CallbackExpressionTransformer` runs a callable on the expression.
- `ExpressionTransformerTestCase` (`src/Bridge/Doctrine/Orm/Test/`) is the PHPUnit base for transformer tests.

### Filter types

All extend `AbstractDoctrineOrmFilterType`, whose parent is `DoctrineOrmFilterType`. Services are `kreyu_data_table.filter.type.doctrine_orm_<name>`.

| Type | Form type | Operators | Extras |
|------|-----------|-----------|--------|
| `StringFilterType` | `TextType` from core `FilterType` | `Equals`, `NotEquals`, `Contains` (default), `NotContains`, `StartsWith`, `EndsWith` | |
| `NumericFilterType` | `NumberType` | `Equals` (default), `NotEquals`, `GreaterThan`, `GreaterThanEquals`, `LessThan`, `LessThanEquals` | |
| `EntityFilterType` | `EntityType` | `Equals` (default), `NotEquals`, `In`, `NotIn` | `choice_label` option. With the `doctrine` registry, `choice_value` defaults to the single identifier field, so saved filters restore their selection. |
| `DateFilterType` | `DateType`, `widget: single_text` | Same as numeric | `PRE_SET_PARAMETERS` binds dates as `date_immutable`. |
| `DateTimeFilterType` | `DateTimeType`, `widget: single_text` | Same as numeric | |
| `DateRangeFilterType` | core `DateRangeType` | `Between`, not selectable | See below the table. |
| `BooleanFilterType` | `ChoiceType` with translated Yes and No | `Equals` (default), `NotEquals` | |
| `CallbackFilterType` | Core default | All | Deprecated; use core `Filter\Type\CallbackFilterType`. Requires `callback`. |

- Each type except string, numeric and callback sets its own active filter formatter from `src/Bridge/Doctrine/Orm/Filter/Formatter/`; boolean uses a closure that shows Yes or No.
- `DateRangeFilterType` adds `TransformDateRangeFilterData` on core `PRE_HANDLE`. It moves `from` to 00:00 and `to` to the last microsecond of its day. With only `from` the operator becomes `GreaterThanEquals`; with only `to`, `LessThanEquals`. The start is then bound as a date.
- The bridge `CallbackFilterType` is its own handler and passes the `DoctrineOrmProxyQueryInterface` to the callback.

## OpenSpout

`AbstractOpenSpoutExporterType::export()` (`src/Bridge/OpenSpout/Exporter/Type/AbstractOpenSpoutExporterType.php`):

1. Creates a temp file from core options `tempnam_dir` and `tempnam_prefix`.
2. Opens the writer from `getWriterClass()` and `getWriterOptions()`.
3. Writes the header row when `use_headers` is on, then every value row, and closes the writer.
4. Deletes the temp file and rethrows if anything throws.
5. Returns an `ExportFile` named `<filename>.<getExtension()>`.

- Styles come from `header_row_style`, `header_cell_style`, `value_row_style` and `value_cell_style` on `OpenSpoutExporterType`. Each takes a `Style`, a callable `(view, options): ?Style`, or `null`.
- `isOpenSpout4()` checks for `Row::setStyle()`. OpenSpout 4 gets the row style on the row; newer releases copy it onto cells that have no style of their own.
- Cell values: `Stringable` becomes a string; scalars, dates, intervals and `null` pass through. Anything else throws `UnexpectedTypeException`.
- Non-numeric strings starting with `=` are written as text, not formulas, unless `pre_calculate_formulas` is on. `CsvExporterType` also catches `+`, `-`, `@`, tab and carriage return, and prefixes such text with `'`.

| Type | Extension | Writer | Options |
|------|-----------|--------|---------|
| `CsvExporterType` | `csv` | `OpenSpout\Writer\CSV\Writer` | `field_delimiter` (`,`), `field_enclosure` (`"`), `should_add_bom` (`true`), `flush_threshold` (500) |
| `XlsxExporterType` | `xlsx` | `OpenSpout\Writer\XLSX\Writer` | `default_row_style`, `should_create_new_sheets_automatically` (`true`), `should_use_inline_strings` (`true`), `default_column_width`, `default_row_height` |
| `OdsExporterType` | `ods` | `OpenSpout\Writer\ODS\Writer` | Same as XLSX without `should_use_inline_strings` |

Services are `kreyu_data_table.exporter.type.open_spout.<csv|xlsx|ods>`, children of the abstract `kreyu_data_table.exporter.type.open_spout.abstract`, which passes the translator. `Bridge\OpenSpout\Exporter\Type\AbstractExporterType` is a deprecated empty subclass of `AbstractOpenSpoutExporterType`.

## PhpSpreadsheet

`AbstractPhpSpreadsheetExporterType::export()` (`src/Bridge/PhpSpreadsheet/Exporter/Type/AbstractPhpSpreadsheetExporterType.php`):

1. `createSpreadsheet()` writes header labels when `use_headers` is on, then cell values. Array values are joined with `, `; their items must be scalar, `Stringable` or `null`.
2. Gets the writer from the concrete type's `getWriter()` and passes `pre_calculate_formulas` to it.
3. Saves to a temp file. `decimal_separator` and `thousands_separator`, when set, apply to `StringHelper` during the save only.
4. Deletes the temp file and rethrows if anything throws.
5. Names the file `pdf` for any `Pdf` writer, else after the writer's lowercased short class name.

Non-numeric text starting with `=` is written as an explicit string unless `pre_calculate_formulas` is on. `CsvExporterType` also catches `+`, `-`, `@`, tab and carriage return, and prefixes such text with `'`. `RichText` never counts as a formula.

| Type | Writer | Options |
|------|--------|---------|
| `CsvExporterType` | `Writer\Csv` | `delimiter`, `enclosure`, `enclosure_required`, `line_ending`, `sheet_index` (0), `use_bom` (`false`), `include_separator_line`, `excel_compatibility`, `output_encoding`, `decimal_separator`, `thousands_separator` |
| `XlsxExporterType` | `Writer\Xlsx` | `office_2003_compatibility` (`false`) |
| `XlsExporterType` | `Writer\Xls` | None |
| `OdsExporterType` | `Writer\Ods` | None |
| `HtmlExporterType` | `Writer\Html` | `sheet_index` (0; `null` writes all sheets), `images_root`, `embed_images`, `use_inline_css`, `generate_sheet_navigation_block` (`true`), `edit_html_callback`, `decimal_separator`, `thousands_separator` |
| `PdfExporterType` | `Writer\Pdf\Dompdf`, `Mpdf` or `Tcpdf` | Parent is `HtmlExporterType`. `library` (required: `dompdf`, `mpdf`, `tcpdf`), `orientation` (default, landscape, portrait) |

Services are `kreyu_data_table.exporter.type.phpspreadsheet_<csv|xls|xlsx|ods|html|pdf>`, children of the abstract `AbstractPhpSpreadsheetExporterType` service, which passes the translator. `Bridge\PhpSpreadsheet\Exporter\Type\AbstractExporterType` is a deprecated empty subclass of `AbstractPhpSpreadsheetExporterType`.

## Gotchas

| Don't | What happens |
|-------|--------------|
| Pass a non-Doctrine proxy query to a Doctrine filter | `UnexpectedTypeException` from `DoctrineOrmFilterHandler::handle()`. |
| Set `keyset: true` on a composite identifier, a plain `Uuid` property or a string identifier | `LogicException` when the rows load, even if the current sort would not need the identifier. |
| List a nullable or unmapped field in `keyset` | `LogicException` when the rows load. |
| Sort a keyset table by a related, nullable or computed column | The page loads by offset, with no error. |
| Use array hydration or scalar `select` expressions with keyset | The page loads by offset, with no error. |
| Hand-build a `Between` filter value without both `from` and `to` | `InvalidArgumentException` from `ExpressionFactory::create()`. `DateRangeFilterType` avoids it by switching to `GreaterThanEquals` or `LessThanEquals`. |
| Turn on `pre_calculate_formulas` for user-entered data | Text starting with `=` becomes a live formula in the file. |
| Use an OpenSpout or PhpSpreadsheet exporter without the library | `LogicException` when the exporter's options resolve. |

## Errors

| Condition | Exception | Where |
|-----------|-----------|-------|
| Doctrine filter gets another proxy query | `UnexpectedTypeException` | `DoctrineOrmFilterHandler::handle()`, bridge `CallbackFilterType::handle()` |
| Proxy query factory gets something other than a `QueryBuilder` | `UnexpectedTypeException` | `DoctrineOrmProxyQueryFactory::create()` |
| Batch size zero or negative | `InvalidArgumentException` | `DoctrineOrmProxyQuery::setBatchSize()` |
| Query without a root entity | `\RuntimeException` | `PaginatorFactory::create()`, `createCursorPaginator()` |
| Keyset query without a root alias or entity | `LogicException` | `DoctrineOrmProxyQuery::getResult()` |
| `keyset: true` on a composite or unsortable identifier | `LogicException` | `DoctrineOrmProxyQuery::getResult()` |
| `keyset` lists a nullable or unmapped field | `LogicException` | `DoctrineOrmProxyQuery::getResult()` |
| Negative first result, or batch size below 1 when batching | `\InvalidArgumentException` | `DoctrineOrmResultSetFactory::create()` |
| Expression without parameters | `InvalidArgumentException` | `ExpressionFactory::create()` |
| `Between` without `from` and `to` | `InvalidArgumentException` | `ExpressionFactory::create()` |
| Transformer gets something other than a `Comparison` | `UnexpectedTypeException` | `AbstractComparisonExpressionTransformer::transform()` |
| Export cell value isn't scalar, date, interval, `Stringable` or `null` | `UnexpectedTypeException` | `AbstractOpenSpoutExporterType::export()` |
| Array item in an export cell isn't scalar, `Stringable` or `null` | `UnexpectedTypeException` | `AbstractPhpSpreadsheetExporterType::export()` |
| OpenSpout missing | `LogicException` | `OpenSpoutExporterType::configureOptions()` |
| PhpSpreadsheet missing | `\LogicException` | `PhpSpreadsheetExporterType::configureOptions()` |
| Unknown PDF library | `\LogicException` | `PdfExporterType::getWriter()`; `library` allowed values reject it first |

## Tests

| Invariant | Test file |
|-----------|-----------|
| Proxy query sorting, pagination, hints, batch size, factories | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryTest.php` |
| Factory accepts only `QueryBuilder` | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryFactoryTest.php` |
| Alias resolution | `tests/Unit/Bridge/Doctrine/Orm/Query/AliasResolverTest.php` |
| Offset windows and batches | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmResultSetFactoryTest.php` |
| Fetch-join and output walker decisions | `tests/Unit/Bridge/Doctrine/Orm/Paginator/PaginatorFactoryTest.php` |
| Keyset cursors, tie-breaker, identifier rules, offset fallbacks, export batches | `tests/Unit/Bridge/Doctrine/Orm/Query/DoctrineOrmProxyQueryKeysetTest.php` |
| Keyset without count through `DataTable`, export batch clearing | `tests/Unit/Bridge/Doctrine/Orm/DataTableKeysetWithoutCountTest.php` |
| Handler events, parameter types, date and entity binding | `tests/Unit/Bridge/Doctrine/Orm/Filter/DoctrineOrmFilterHandlerTest.php` |
| Parameter names and values | `tests/Unit/Bridge/Doctrine/Orm/Filter/ParameterFactory/ParameterFactoryTest.php` |
| Expressions per operator, `Between` rules | `tests/Unit/Bridge/Doctrine/Orm/Filter/ExpressionFactory/ExpressionFactoryTest.php` |
| Transformer order and output | `tests/Unit/Bridge/Doctrine/Orm/Filter/EventListener/ApplyExpressionTransformersTest.php`, `tests/Unit/Bridge/Doctrine/Orm/Filter/ExpressionTransformer/` |
| Date range normalization | `tests/Unit/Bridge/Doctrine/Orm/Filter/EventListener/TransformDateRangeFilterDataTest.php` |
| Active filter formatters | `tests/Unit/Bridge/Doctrine/Orm/Filter/Formatter/` |
| CSV formula escaping (OpenSpout) | `tests/Unit/Bridge/OpenSpout/Exporter/Type/CsvExporterTypeTest.php` |
| CSV formula escaping (PhpSpreadsheet) | `tests/Unit/Bridge/PhpSpreadsheet/Exporter/Type/CsvExporterTypeTest.php` |

Doctrine fixtures (entities, entity manager factory, unsupported proxy query) live in `tests/Unit/Bridge/Doctrine/Orm/Fixtures/`.

## Related

- [query-and-data-sources.md](query-and-data-sources.md): proxy query contract and result sets
- [pagination-keyset.md](pagination-keyset.md): keyset options, cursors and view
- [filters.md](filters.md): backend-agnostic filter pipeline
- [exporters.md](exporters.md): export pipeline these types plug into
- [type-system.md](type-system.md): type registry and `getParent()` resolution
