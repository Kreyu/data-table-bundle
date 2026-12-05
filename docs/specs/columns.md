# Columns

Columns turn each row into header and value cells, for HTML and for exports.
They run on the shared type machinery ([type-system.md](type-system.md)); this page covers what is column-specific.

## Lifecycle

```mermaid
flowchart LR
    F["ColumnFactory::createNamedBuilder()"] --> R["ColumnRegistry::getType()"]
    R --> B["ResolvedColumnType::createBuilder()<br/>resolves options"]
    B --> BC["ResolvedColumnType::buildColumn()<br/>parent → type → extensions"]
    BC --> C["ColumnBuilder::getColumn()<br/>locked config"]
    C --> D["DataTable::addColumn()<br/>setDataTable()"]
    D --> V["Column::createHeaderView() / createValueView()<br/>createExportHeaderView() / createExportValueView()"]
    V --> T["DataTableRenderer::renderColumnHeader() / renderColumnValue()"]
```

- `ColumnFactory::createBuilder()` without a name uses the type's block prefix as the column name.
- `ResolvedColumnType` calls every `build*()` and `configureOptions()` parent first, then the inner type, then its extensions, like Symfony Form.
- `ColumnConfigBuilder::getColumnConfig()` returns a locked clone; setters on it throw `BadMethodCallException`.
- `ColumnType::buildColumn()` copies `property_path`, `sort`, `priority`, `visible`, `personalizable` and `export` onto the config. `setSortable()` gets `sort !== false`, `setExportable()` gets `export !== false`.
- Types and extensions register through autoconfiguration: tags `kreyu_data_table.column.type` and `kreyu_data_table.column.type_extension` (`src/DependencyInjection/KreyuDataTableExtension.php`), collected by `RegisterTypesPass`.
- Extensions implement `ColumnTypeExtensionInterface` (or extend `AbstractColumnTypeExtension`) and list their types in `getExtendedTypes()`.

## Value pipeline

`ColumnType::buildValueView()` and `ColumnType::buildExportValueView()` run the same two steps (`src/Column/Type/ColumnType.php`).

1. `getColumnDataFromRowData()` reads the cell data:
   - row data is `null` → `null`
   - `getter` set → `getter($rowData, $column, $options)`
   - `property_path` (or the column name when `null`) is a string or `PropertyPathInterface`, and the row is an array or object → `property_accessor->getValue()`
   - otherwise the whole row data, which is what `property_path: false` gives
2. `getColumnValueFromColumnData()` formats it:
   - data is `null` → `null`, and the formatter doesn't run
   - `formatter` set → `formatter($data, $rowData, $column, $options)`
   - otherwise the data unchanged

`ColumnValueView` stores both as `$view->data` / `$view->value` and as `vars['data']` / `vars['value']`.

### HTML translation

- `value_translation_domain` defaults to `false`, so values aren't translated.
- `null` falls back to the table's `translation_domain`.
- Values implementing `TranslatableInterface` are always translatable.
- `translation_key` falls back to the value when the value is a string or translatable.
- `value_attr`, `value_cell_attr` and `value_translation_parameters` accept a callable `fn ($data, $rowData)`, resolved by `ColumnType::resolveRowDataOption()`.

### Export

`ColumnType::getExportOptions()` turns `export: true` into `[]` and `false` into "skip the export views".
Setting `export` to an array overrides options for exports only:

| Key | Read by |
|-----|---------|
| `getter`, `property_path`, `property_accessor`, `formatter` | `ColumnType::buildExportValueView()` |
| `value_translation_key`, `value_translation_domain`, `value_translation_parameters` | `ColumnType::buildExportValueView()` |
| `label`, `header_translation_domain`, `header_translation_parameters` | `ColumnType::buildExportHeaderView()` |
| `visible`, `personalizable`, `priority` | `DataTable::getExportableColumns()` through `DataTable::getColumnExportOptions()` |
| `entry_type`, `entry_options`, `separator`, `separator_html` | `CollectionColumnType::buildExportValueView()` |

- Missing keys inherit the regular option.
- Export translation needs a translator and a non-empty string domain. Header and value domains fall back to the table's domain, then `false`.
- `DataTable::getExportableColumns()` keeps exportable columns that are visible under the export overrides, personalization and the current visibility group, sorted by export priority.

## Base options

`ColumnType::configureOptions()` defines these for every column.

| Option | Type | Default | Meaning |
|--------|------|---------|---------|
| `label` | `null\|string\|TranslatableInterface` | `null` | Header label; `null` asks the table's label strategy |
| `header_translation_domain` | `null\|false\|string` | `null` | `null` uses the table's domain; `false` disables |
| `header_translation_parameters` | `array` | `[]` | `null` is normalized to `[]` |
| `value_translation_key` | `null\|string` | `null` | Used instead of the value |
| `value_translation_domain` | `null\|false\|string` | `false` | `null` uses the table's domain |
| `value_translation_parameters` | `array\|callable` | `[]` | Callable gets `$data, $rowData` |
| `template` | `string` | `@KreyuDataTable/column/column.html.twig` | Must sit in a column template directory |
| `sort` | `bool\|string` | `false` | `true` sorts by the column name; a string is the sort path |
| `filter` | `null\|string` | `null` | Filter type rendered in the header |
| `filter_options` | `array` | `[]` | Options for that filter |
| `export` | `bool\|array` | `false` | Array overrides options in exports |
| `formatter` | `null\|callable` | `null` | Turns data into the value |
| `property_path` | `null\|bool\|string\|PropertyPathInterface` | `null` | `null` uses the column name; `false` passes the whole row |
| `property_accessor` | `PropertyAccessorInterface` | new accessor | Reads `property_path` |
| `getter` | `null\|callable` | `null` | Replaces the property accessor |
| `header_attr` | `array` | `[]` | Header cell attributes |
| `value_attr` | `array\|callable` | `[]` | Value element attributes |
| `value_cell_attr` | `array\|callable` | `[]` | Value cell attributes |
| `priority` | `int` | `0` | Higher renders first |
| `visible` | `bool` | `true` | Initial visibility |
| `personalizable` | `bool` | `true` | Users can hide and reorder it |
| `column_visibility_groups` | `string[]` | `[]` | Groups that show the column; empty shows it in every group |

`header_translation_domain`, `value_translation_domain` and the date `timezone` reject `true` through `ColumnType::isNotTrue()`.

### Header filter

`DataTableBuilder::addColumnFilters()` adds a filter named after the column with `filter` / `filter_options`.
When `property_path` is a plain string without `[`, it becomes the filter's default `query_path`, dot-joined.

## Built-in types

All live in `src/Column/Type/`, are `final` and are registered in `src/Resources/config/columns.php`.
`ColumnType` is the root (`getParent()` returns `null`, block prefix `column`).
`AbstractColumnType::getParent()` returns `ColumnType`, and its block prefix is the short class name without `ColumnType`.

| Type | Parent type | Template | Own options and defaults |
|------|-------------|----------|--------------------------|
| `TextColumnType` | `ColumnType` | `text` | none |
| `NumberColumnType` | `ColumnType` | `number` | `use_intl_formatter` (`true`); `intl_formatter_options` with nested `attrs` (`[]`) and `style` (`'decimal'`) |
| `MoneyColumnType` | `NumberColumnType` | `money` | `currency` (required, string or `fn ($rowData)`); `divisor` (`null`, int, not `0`) |
| `BooleanColumnType` | `ColumnType` | `boolean` | `label_true` (`'Yes'`), `label_false` (`'No'`); sets `value_translation_domain` to `KreyuDataTable` |
| `LinkColumnType` | `ColumnType` | `link` | `href` (`'#'`), `target` (`null`); callables get `$data, $rowData, $column` |
| `HtmlColumnType` | `ColumnType` | `html` | `raw` (`true`), `strip_tags` (`false`), `allowed_tags` (`null`, string or `string[]`) |
| `IconColumnType` | `ColumnType` | `icon` | `icon` (required), `icon_attr` (`[]`); callables get the value |
| `EnumColumnType` | `ColumnType` | `enum` | none; default `formatter` returns `trans()` for translatable enums when a translator exists, else the case `name` |
| `CollectionColumnType` | `ColumnType` | `collection` | `entry_type` (`TextColumnType`), `entry_options` (`[]`), `separator` (`', '`), `separator_html` (`false`) |
| `TemplateColumnType` | `ColumnType` | `template` | `template_path` (required), `template_vars` (`[]`); callables get `$data, $column` |
| `DateColumnType` | `ColumnType` | `date` | `format` (`'d.m.Y'`), `timezone` (`null`) |
| `DateTimeColumnType` | `ColumnType` | `date_time` | `format` (`'d.m.Y H:i:s'`), `timezone` (`null`) |
| `DatePeriodColumnType` | `ColumnType` | `date_period` | `format` (`'d.m.Y'`), `timezone` (`null`), `separator` (`' - '`) |
| `CheckboxColumnType` | `ColumnType` | `checkbox` | `identifier_name` (`'id'`); sets `label` `'□'` and `property_path` `'id'` |
| `ActionsColumnType` | `ColumnType` | `actions` | `actions` (`[]`); sets `label` "Actions", `export: false`, `property_path: false` |

Templates are `@KreyuDataTable/column/<name>.html.twig`.

### Type notes

- **`AbstractDateTimeColumnType`** is a PHP base for the date types, not a type. It defines `format` and `timezone`, and normalizes `export` so exports get a formatter that formats in the target timezone. `timezone: null` uses Twig's `CoreExtension` timezone, else PHP's default; `false` keeps the date's own.
- **`NumberColumnType::buildExportValueView()`** turns numeric strings into `int` or `float`.
- **`MoneyColumnType`** divides by `divisor` in `vars['value']` for HTML and in `$view->value` for exports.
- **`BooleanColumnType`** normalizes `export` so exports get `label_true` / `label_false` after any user `formatter`.
- **`CollectionColumnType`** stores the column factory in the `prototype_factory` attribute, then builds one child column per item named by its index. Children get `getter: fn ($value) => $value` unless `entry_options` set a `property_path`. Exports join the children's values with the translated `separator`.
- **`ActionsColumnType`** resolves each `actions` entry: action builders and actions pass through; arrays (`type` required, `type_options`, `visible` bool or `fn ($value)`) go through the action factory in `ActionContext::Row`. With `property_path: false`, `$value` is the row.
- **Auto-added columns:** `DataTableBuilder` prepends `__batch` (`CheckboxColumnType`, priority `1000`) when batch actions exist, and appends `__actions` (`ActionsColumnType`) when row actions exist. Either is skipped when a column with that name already exists or auto-adding is off. See [actions.md](actions.md).

## Templates

Each column renders from its `template` option, not from block prefixes. `DataTableRenderer::renderColumnBlock()` loads the resolved template and renders its `header` or `value` block, with `column_template` in the context.

- `column/column.html.twig` defines `value` and `header`; every other built-in template extends it, and `money` extends `number`.
- A `label` block in the column template replaces the header label (`column_header_label` in `theme/base.html.twig`).
- `vars['block_prefixes']` lists the type chain (`ColumnType::getColumnBlockPrefixes()`), but column rendering doesn't use it.

`ColumnTemplateResolver::getCandidates()` looks up templates in this order, per theme in the table's theme chain:

| `template` starts with | Looked up in |
|------------------------|--------------|
| `@KreyuDataTable/column/` | `<template_directory>/theme/<theme>/column/<name>`, then `@KreyuDataTable/theme/<theme>/column/<name>`, then the template itself |
| `<template_directory>/column/` | `<template_directory>/theme/<theme>/column/<name>`, then the template itself |
| `@!KreyuDataTable/column/` | only the template itself |

- `template_directory` defaults to `data_table`.
- Theme names come from the `extends` chain of each theme. Block-only themes (name starts with `_`) and bundle icon themes are skipped.
- Themed copies ship for `bootstrap_5`, `daisyui`, `tabler` and `tailwind` in `src/Resources/views/theme/<theme>/column/`.
- `ColumnType::normalizeTemplate()` validates the option through `ColumnTemplateResolver::getColumnTemplateName()` while options resolve.

App templates that extend `@KreyuDataTable/column/...` get a theme-aware parent: `ColumnParentNodeVisitor` swaps the `extends` node for `ColumnParentExpression`, which calls `DataTableExtension::resolveColumnParent()` and then `ColumnTemplateResolver::resolveParent()`. The parent is the next existing candidate after the caller.

## Sorting links

`ColumnSortUrlGenerator::generate()` drops every current sort parameter, adds the next direction for each given header, and resets to the first page.

| Current direction | Next |
|-------------------|------|
| none | `asc` |
| `asc` | `desc` |
| `desc` | `none` when `sorting_clearable` (default), else `asc` |

`DataTableRenderer::generateColumnSortUrl()` exposes it as Twig `data_table_column_sort_url`.

## Gotchas

| Don't | What happens |
|-------|--------------|
| Call `Column::getDataTable()` before `DataTable::addColumn()` | `BadMethodCallException` |
| Set `sort: true` and expect it to sort by `property_path` | It sorts by the column name; pass the path as a string to `sort` |
| Expect `formatter` or a boolean export label for `null` data | `getColumnValueFromColumnData()` returns `null` before the formatter runs |
| Read `Column::getPropertyPath()` to learn whether the column reads a property | It falls back to the column name even with `property_path: false`; the value pipeline reads the options instead |
| Feed `CollectionColumnType` a collection with string keys | `UnexpectedTypeException`; children need integer indexes |
| Point `template` outside the column directories or use `..` | `InvalidOptionsException` while options resolve |
| Use a search filter type as a column's `filter` | `LogicException`; add it with `addFilter()` |
| Give a column a `filter` when a filter with its name exists | `LogicException` |
| Read `$view->value` in a `MoneyColumnType` extension for HTML | It's undivided; the divided amount is in `vars['value']` |

## Errors

| Condition | Exception | Where |
|-----------|-----------|-------|
| Unknown column type | `InvalidArgumentException` | `TypeRegistryTrait::getResolvedType()` |
| Circular `getParent()` chain | `LogicException` with the chain | `TypeRegistryTrait::getResolvedType()` |
| Type or extension service of the wrong class | `UnexpectedTypeException` | `TypeRegistryTrait::requireInstanceOf()` |
| Invalid option | Same OptionsResolver exception class, message prefixed with column name and type | `ResolvedColumnType::createBuilder()` |
| Template outside column directories or with `..` | `InvalidOptionsException` | `ColumnType::normalizeTemplate()` |
| Column template not found | Twig `LoaderError` listing every candidate | `ColumnTemplateResolver::findTemplate()` |
| Header or value view without a parent row view | `InvalidArgumentException` | `ResolvedColumnType::createHeaderViewWithParent()`, `createValueViewWithParent()` |
| Column not attached to a table | `BadMethodCallException` | `Column::getDataTable()` |
| Column factory read before it's set | `BadMethodCallException` | `ColumnConfigBuilder::getColumnFactory()` |
| Setter on a locked config | `BadMethodCallException` | `LockableBuilderTrait::ensureNotLocked()` |
| Unknown column name | `OutOfBoundsException` | `DataTable::getColumn()` |
| Column lists an undefined visibility group | `InvalidArgumentException` | `DataTable::assertColumnVisibilityGroupDefined()` |
| Header filter is a search filter, or its name is taken | `LogicException` | `DataTableBuilder::addColumnFilters()` |
| Collection item key isn't an int | `UnexpectedTypeException` | `CollectionColumnType::createChildrenColumnValueViews()` |
| Sort URL without a current request, or without `_route` | `LogicException` | `AbstractUrlGenerator::getCurrentRequest()`, `generateUrl()` |

Exceptions without a namespace above are in `Kreyu\Bundle\DataTableBundle\Exception\`.

## Tests

| Invariant | Test file |
|-----------|-----------|
| Pipeline, translation, export overrides, base options, template validation, block prefixes | `tests/Unit/Column/Type/ColumnTypeTest.php` |
| Per-type behavior | `tests/Unit/Column/Type/{Boolean,Checkbox,Collection,DateTime,Enum,Html,Link,Money,Number,Template}ColumnTypeTest.php` |
| Every built-in type renders in Twig | `tests/Integration/ColumnRenderingTest.php` |
| Builder, config, factory | `tests/Unit/Column/{ColumnBuilderTest,ColumnConfigBuilderTest,ColumnFactoryTest}.php` |
| Registry: missing, circular and invalid types, extensions | `tests/Unit/Column/ColumnRegistryTest.php` |
| Sort direction cycle and preserved query parameters | `tests/Unit/Column/ColumnSortUrlGeneratorTest.php` |
| Template lookup order and theme-aware parents | `tests/Unit/Twig/DataTableRendererTest.php` |
| Ordering, visibility, exportable columns, visibility groups | `tests/Unit/DataTableTest.php` |
| Auto-added `__batch` and `__actions` columns | `tests/Unit/DataTableBuilderTest.php` |
| Header filter joins the filtration form | `tests/Integration/DataTableBundleIntegrationTest.php` |

## Related

- [type-system.md](type-system.md)
- [actions.md](actions.md)
- [filters.md](filters.md)
- [exporters.md](exporters.md)
- [personalization.md](personalization.md)
- [query-and-data-sources.md](query-and-data-sources.md)
- [infrastructure.md](infrastructure.md)
- [core-data-table.md](core-data-table.md)
