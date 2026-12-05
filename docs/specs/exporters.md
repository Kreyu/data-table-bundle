# Exporters

Exporters turn a data table into a downloadable file; this page covers the pipeline, the type contract and the export form.

Exporter types resolve like Form types: registry → resolved type → builder → config → `Exporter` (see [type-system.md](type-system.md)).
Concrete CSV, XLSX, ODS, XLS, HTML and PDF types live in the OpenSpout and PhpSpreadsheet bridges (see [bridges.md](bridges.md)).

## Pipeline

```mermaid
flowchart TD
    request[HttpFoundationRequestHandler::export] -->|valid form| setData[DataTable::setExportData]
    controller[controller: isExporting] --> export[DataTable::export]
    setData -.-> export
    export --> clone[clone table, normalize strategy]
    clone --> pre[PRE_EXPORT event]
    pre --> prep[IncludeAll: paginate without limit / reset personalization]
    prep --> view[DataTable::createExportView]
    view --> exporter[Exporter::export]
    exporter --> resolved[ResolvedExporterType::export]
    resolved --> post[POST_EXPORT event]
    post --> file[ExportFile]
```

`HttpFoundationRequestHandler::export()` only stores the submitted `ExportData` on the table.
The app's controller checks `isExporting()` and calls `export()` itself.

`DataTable::export(?ExportData)` in `src/DataTable.php`:

1. Throws when exporting is disabled, or when no column has `export` set.
2. Clones the table. `DataTable::__clone()` clones config and query, so pagination changes stay off the original.
3. Picks the data: the argument, else `getExportData()`, else the config's `getDefaultExportData()`, else `ExportData::fromDataTable()`.
4. Rewrites `strategy` to `ExportStrategy::getNonDeprecatedCase()`. This mutates the `ExportData` object it picked.
5. Dispatches `DataTableEvents::PRE_EXPORT` with a `DataTableExportEvent`. Listeners can swap the data with `setExportData()`.
6. `IncludeAll` → paginates the clone to page 1 with no per-page limit, without persistence.
7. `includePersonalization` false → resets the clone's personalization with `PersonalizationData::fromDataTable()`.
8. Picks the exporter by name through `getExporter()`, or the first one added when the name is null.
9. Filename is `ExportData::$filename`, else the table name.
10. Calls `Exporter::export($clone->createExportView(), $filename)`.
11. Dispatches `DataTableEvents::POST_EXPORT` with a `DataTablePostExportEvent` and returns its `getExportFile()`. Listeners can replace the file.

## Export view

`DataTableType::buildExportView()` in `src/Type/DataTableType.php` builds the view exporters write from:

- `headerRow` holds one `createExportHeaderView()` per column from `DataTable::getExportableColumns()`.
- `valueRows` is a lazy `RowIterator` over `getItems()`, with one `createExportValueView()` per exportable column.
- Rows stream batch by batch, so `PRE_BATCH` and `POST_BATCH` fire during the export.

`DataTable::getExportableColumns()` keeps columns whose config `isExportable()` and that pass visibility.
The column's `export` option can be an array with `visible`, `personalizable` and `priority`; each key overrides the column's own value for the export.
Personalization (when enabled and the column is personalizable) then decides visibility and priority, and column visibility groups still apply.
Columns are sorted by priority, highest first.

## Types

`ExporterTypeInterface` in `src/Exporter/Type/ExporterTypeInterface.php` has `export()`, `buildExporter()`, `configureOptions()`, `getName()` and `getParent()`.
`export()` returns `?ExportFile`; null means "let the parent handle it".

`ResolvedExporterType::export()` calls the inner type first, then walks up the parents until one returns a file.
If the root returns null too, it throws `LogicException`.
Type extensions (`ExporterTypeExtensionInterface`) only get `buildExporter()` and `configureOptions()`; they can't take part in `export()`.

| Type | File | Role |
|------|------|------|
| `ExporterType` | `src/Exporter/Type/ExporterType.php` | Root type, name `exporter`, no parent. `export()` returns null. |
| `AbstractExporterType` | `src/Exporter/Type/AbstractExporterType.php` | Base for user types. Parent is `ExporterType`, name comes from the class short name. |
| `CallbackExporterType` | `src/Exporter/Type/CallbackExporterType.php` | Calls the required `callback` option with `(DataTableView, ExporterInterface, string $filename, array $options)` and returns its `ExportFile`. |

`AbstractExporterType::getTempnam()` creates a temp file from the `tempnam_dir` and `tempnam_prefix` options through Symfony Filesystem.

Root options from `ExporterType::configureOptions()`:

| Option | Default | Meaning |
|--------|---------|---------|
| `use_headers` | `true` | Bridges write the header row when true. |
| `label` | `null` | Choice label in the export form; the exporter name is used when null. |
| `tempnam_dir` | `sys_get_temp_dir()` | Directory for `getTempnam()`. |
| `tempnam_prefix` | `exporter_` | File prefix for `getTempnam()`. |
| `pre_calculate_formulas` | `false` | Bool. When false, bridges write formula-like text as plain text (see [bridges.md](bridges.md)). |

## Exporter objects

- `ExporterFactory::createNamedBuilder()` resolves the type, creates the builder through `ResolvedExporterType::createBuilder()` (which resolves options) and runs `buildExporter()` down the chain: parent, inner type, then extensions.
- `ExporterFactory::createBuilder()` names the exporter after its type's `getName()`.
- `ExporterBuilder::getExporter()` returns an `Exporter` holding a locked copy of the config from `ExporterConfigBuilder::getExporterConfig()`.
- `Exporter::export()` calls `getConfig()->getType()->export($view, $this, $filename, $options)`.
- `DataTable::addExporter()` calls `Exporter::setDataTable($this)`; `getDataTable()` throws until that happens.
- `DataTableBuilder::addExporter()` with a name stores type and options and builds the exporter only when `getExporter()`, `getExporters()` or `getDataTable()` asks for it.
- `ExportFile` in `src/Exporter/ExportFile.php` extends HttpFoundation `File`. `getFilename()` returns the download name, or the path when none was given.

Services live in `src/Resources/config/exporter.php`: registry, factory, `ExporterType`, `CallbackExporterType` and every bridge type.
Classes implementing `ExporterTypeInterface` or `ExporterTypeExtensionInterface` get the `kreyu_data_table.exporter.type` or `.type_extension` tag through autoconfiguration; `RegisterTypesPass` feeds them to the registry.

## Export data and form

`ExportData` in `src/Exporter/ExportData.php` has public `filename`, `exporter` (name), `strategy` (default `IncludeAll`) and `includePersonalization` (default true).

- `ExportData::fromArray()` takes snake_case keys, drops unknown ones, accepts a strategy string or enum and an exporter name or `ExporterInterface`.
- `ExportData::fromDataTable()` sets only `filename`, to the table's name.

`ExportStrategy` in `src/Exporter/ExportStrategy.php` has `IncludeCurrentPage` and `IncludeAll`, plus deprecated `INCLUDE_CURRENT_PAGE` and `INCLUDE_ALL`, which `getNonDeprecatedCase()` maps to the new cases.

`DataTable::createExportFormBuilder()` builds `ExportDataType` from the configured export form factory, named after `getExportParameterName()`, with the table's exporters and default data.
`ExportDataType` in `src/Exporter/Form/Type/ExportDataType.php`:

- `filename` is required and can't contain `/` or `\`.
- `exporter` is a choice of exporter names, labelled by each exporter's `label` option.
- `strategy` uses `ExportStrategyType`, an `EnumType` limited to the two non-deprecated cases.
- `includePersonalization` is an optional checkbox.

## Gotchas

| Don't | What happens |
|-------|--------------|
| Read rows through `$exporter->getDataTable()` inside a type's `export()` | It returns the original table, not the export clone, so `IncludeAll` pagination and the personalization reset don't apply. Use the passed `DataTableView`. |
| Return null from every type up to the root | `ResolvedExporterType::export()` throws `LogicException`. |
| Put export logic in a type extension | Extensions have no `export()` hook. Write a child type instead. |
| Give two exporters the same `label` | `ExportDataType` builds choices with `array_flip()`, so only the last exporter with that label stays in the form. |
| Expect the handler to send the file | `HttpFoundationRequestHandler::export()` only calls `setExportData()`. The controller must call `export()`. |
| Pass a shared `ExportData` and reuse it | `DataTable::export()` overwrites its `strategy` with the non-deprecated case. |

## Errors

| Condition | Exception | Where |
|-----------|-----------|-------|
| Exporting disabled | `RuntimeException` | `DataTable::export()`, `DataTable::createExportFormBuilder()` |
| No column has `export` set | `LogicException` | `DataTable::export()` |
| Named exporter missing on the table | `OutOfBoundsException` | `DataTable::getExporter()` |
| No exporter on the table | `RuntimeException` | `DataTable::getExportExporter()` |
| No export form factory | `RuntimeException` | `DataTable::createExportFormBuilder()` |
| Named exporter missing on the builder | `InvalidArgumentException` | `DataTableBuilder::getExporter()` |
| No type in the chain returns a file | `LogicException` | `ResolvedExporterType::export()` |
| Exporter not attached to a table | `BadMethodCallException` | `Exporter::getDataTable()` |
| Unknown exporter type | `InvalidArgumentException` | `TypeRegistryTrait::getResolvedType()` |
| Circular `getParent()` chain | `LogicException` | `TypeRegistryTrait::getResolvedType()` |
| Invalid options | OptionsResolver exception, message prefixed with exporter name and type | `ResolvedExporterType::createBuilder()` |
| Config builder changed after `getExporterConfig()` | `BadMethodCallException` | `LockableBuilderTrait::ensureNotLocked()` |
| Bridge library not installed | `LogicException` while resolving options | `OpenSpoutExporterType::configureOptions()`, `PhpSpreadsheetExporterType::configureOptions()` |

Apart from the OptionsResolver row, exceptions are the bundle's own `Kreyu\Bundle\DataTableBundle\Exception\*`. `PhpSpreadsheetExporterType` is the outlier: it throws the global `\LogicException`.

## Tests

| Invariant | Test file |
|-----------|-----------|
| Export walks up to the parent type when a type returns null | `tests/Unit/Exporter/ExporterBuilderTest.php` |
| Builder returns an exporter with a locked config | `tests/Unit/Exporter/ExporterBuilderTest.php` |
| Config builder getters | `tests/Unit/Exporter/ExporterConfigBuilderTest.php` |
| Factory names builders and exporters | `tests/Unit/Exporter/ExporterFactoryTest.php` |
| Registry resolves parents, extensions and decorated types, and rejects cycles and invalid types | `tests/Unit/Exporter/ExporterRegistryTest.php` |
| Exportable columns honour the `export` option, personalization and visibility groups | `tests/Unit/DataTableTest.php` |
| Export without an exportable column fails | `tests/Unit/DataTableTest.php` |
| Batch events fire per batch during export | `tests/Unit/Bridge/Doctrine/Orm/DataTableKeysetWithoutCountTest.php` |
| Formula text is escaped unless `pre_calculate_formulas` is set | `tests/Unit/Bridge/OpenSpout/Exporter/Type/CsvExporterTypeTest.php`, `tests/Unit/Bridge/PhpSpreadsheet/Exporter/Type/CsvExporterTypeTest.php` |
| Export events and export view keep the row type | `tests/Types/EventFlow.php`, `tests/Types/RowTypeFlow.php` |

`src/Test/Exporter/ExporterTypeTestCase.php` and `ExporterIntegrationTestCase.php` are shipped base classes for testing exporter types.

## Related

- [type-system.md](type-system.md)
- [bridges.md](bridges.md)
- [core-data-table.md](core-data-table.md)
- [columns.md](columns.md)
- [personalization.md](personalization.md)
