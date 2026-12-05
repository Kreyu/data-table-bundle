# Architecture overview

Find where each part of the bundle lives and how a table goes from type class to rendered view.

These specs describe how the bundle is built. Usage docs live in [`docs/src/`](../src/). Where a spec and the code disagree, the code wins.

## Form component mapping

The bundle ports Symfony Form's architecture to tables. Data tables, columns, filters, actions and exporters all use the same type machinery, specified once in [type-system.md](type-system.md).

| Form component | This bundle | Spec |
|----------------|-------------|------|
| `FormTypeInterface` / `AbstractType` | `DataTableTypeInterface` / `AbstractDataTableType` | [type-system.md](type-system.md) |
| `ResolvedFormType` | `ResolvedDataTableType`, plus `ResolvedColumnType`, `ResolvedFilterType`, `ResolvedActionType`, `ResolvedExporterType` | [type-system.md](type-system.md) |
| `FormTypeExtensionInterface` | `DataTableTypeExtensionInterface`, plus one per component | [type-system.md](type-system.md) |
| `FormRegistry` / `FormFactory` | `DataTableRegistry` / `DataTableFactory` | [type-system.md](type-system.md) |
| `FormBuilder` → `Form` | `DataTableBuilder` → `DataTable` | [core-data-table.md](core-data-table.md) |
| `FormView` | `DataTableView` | [core-data-table.md](core-data-table.md) |

Every subsystem follows the same spine: mutable builder → locked config → runtime object → view.

**Share behavior through `getParent()`, never PHP inheritance.** Every built-in type is `final`.

## Subsystem map

| Subsystem | What it owns | Spec |
|-----------|--------------|------|
| Type system | Types, resolved types, extensions, registries, factories, builders | [type-system.md](type-system.md) |
| Core data table | `DataTable` runtime, lifecycle, request handling, views, events | [core-data-table.md](core-data-table.md) |
| Columns | Header and value cells, value resolution, formatting | [columns.md](columns.md) |
| Filters | Filter types, operators, filtration form, query handlers | [filters.md](filters.md) |
| Actions | Global, batch and row actions, confirmation modals | [actions.md](actions.md) |
| Exporters | Export pipeline, `ExportFile`, `ExportStrategy` | [exporters.md](exporters.md) |
| Query and data sources | `ProxyQueryInterface`, `ResultSetInterface`, sorting, offset pagination | [query-and-data-sources.md](query-and-data-sources.md) |
| Keyset pagination | `keyset` option, signed cursor links, Doctrine cursor paginator | [pagination-keyset.md](pagination-keyset.md) |
| Persistence | Per-subject storage of sorting, pagination, filtration and personalization | [persistence.md](persistence.md) |
| Personalization | Column order and visibility, personalization form | [personalization.md](personalization.md) |
| Bridges | Doctrine ORM, OpenSpout and PhpSpreadsheet integrations | [bridges.md](bridges.md) |
| Infrastructure | DI config, Twig and themes, profiler, maker, events, exceptions | [infrastructure.md](infrastructure.md) |

## Request lifecycle

```mermaid
flowchart TD
    controller["Controller: DataTableFactoryAwareTrait::createDataTable(type, query, options)"]
    controller --> resolve["DataTableFactory::createNamedBuilder(): registry resolves the type with its parents and extensions"]
    resolve --> builder["ResolvedDataTableType::createBuilder(): OptionsResolver runs"]
    builder --> proxy["Query wrapped in a ProxyQuery by the first ProxyQueryFactory whose supports() accepts it"]
    proxy --> build["type buildDataTable(): columns, filters, actions and exporters added"]
    build --> assemble["DataTableBuilder::getDataTable(): auto-added components, everything resolved, DataTable built"]
    assemble --> handle["DataTable::handleRequest(): HttpFoundationRequestHandler"]
    handle --> exporting{"DataTable::isExporting()"}
    exporting -- yes --> export["DataTable::export() returns ExportFile"]
    exporting -- no --> view["DataTable::createView(): initialize() runs, view built, Twig theme renders it"]
```

- **Query.** `DataTableFactory::createNamedBuilder()` uses `ResolvedDataTableType::createDefaultQuery()` when no data is passed. Data that no factory supports throws `UnexpectedTypeException`.
- **Auto-added components.** `DataTableBuilder::getDataTable()` adds the batch checkbox column, the actions column, the search filter and a header filter for each column with a `filter` option.
- **Request order.** `HttpFoundationRequestHandler::handleRequest()` runs filter → sort → personalize → column visibility group → paginate → export → Turbo frame.
- **Cursor.** `HttpFoundationRequestHandler::getSignedCursor()` reads the cursor parameter only from a URL that `UriSigner` accepts. `PaginationUrlGenerator` signs those links.
- **Initialization.** `DataTable::initialize()` fills each state the request didn't set from persistence, else from the configured defaults.
- **Keyset.** `DataTable::paginate()` copies the `keyset` option onto `PaginationData`. `DoctrineOrmProxyQuery::getResult()` then pages by cursor, and falls back to offset for page jumps without a cursor or queries keyset can't handle.
- **Pagination object.** `DataTable::getPagination()` builds it lazily from the result set's counts and cursors. Under `keyset_without_count`, the total count is skipped.

Details: [core-data-table.md](core-data-table.md), [pagination-keyset.md](pagination-keyset.md).

## Invariants

These hold in every subsystem. Break one and the code throws.

- **Configs are locked.** Each `*ConfigBuilder::get*Config()` returns a locked clone; calling a builder method on it throws `BadMethodCallException` from `LockableBuilderTrait::ensureNotLocked()`.
- **Type cycles fail.** Every registry resolves types through `TypeRegistryTrait`. A `getParent()` cycle throws `LogicException` listing the whole chain.
- **Components resolve late.** `DataTableBuilder` stores columns, filters, actions and exporters as `[type, options]` pairs and resolves them in `getDataTable()`.
- **Row views can't be set by offset.** `HeaderRowView::offsetSet()` and `ValueRowView::offsetSet()` throw. `offsetUnset()` removes the cell, as in `FormView`.
- **Disabled features are skipped, or throw on direct use.** `DataTable::sort()`, `paginate()`, `filter()` and `personalize()` return without effect when their feature is off. `getPagination()`, `export()` and the `create*FormBuilder()` methods throw `RuntimeException`.
