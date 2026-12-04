# DataTable type

[`DataTableType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Type/DataTableType.php) represents a base data table, and should be used as a base for every data table defined in the system.

## Options

### `title`

- **type**: `null`, `string` or `TranslatableInterface`
- **default**: `null`

### `title_translation_parameters`

- **type**: `array`
- **default**: `[]`

### `translation_domain`

- **type**: `null`, `bool` or `string`
- **default**: `null`

### `themes`

- **type**: `null` or `string[]`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `form_themes`

- **type**: `string[]`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults), `[]` unless set

Your form themes for the table's forms: filters dialog, header filters, search, export and personalization. They're applied after the data table theme, so their blocks win.

```php
$builder = $this->createDataTableBuilder($query, [
    'form_themes' => ['form/date_range_theme.html.twig'],
]);
```

See [Your form themes](../../docs/features/theming.md#your-form-themes).

### `column_factory`

- **type**: `null` or `ColumnFactoryInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `filter_factory`

- **type**: `null` or `FilterFactoryInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `action_factory`

- **type**: `null` or `ActionFactoryInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `exporter_factory`

- **type**: `null` or `ExporterFactoryInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `request_handler`

- **type**: `null` or `RequestHandlerInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `label_strategy`

- **type**: `null` or `LabelStrategyInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

Turns column, filter and action names into labels when they have no `label` option.
`getLabel(string $name, LabelContext $context)` gets the name and what the label is for: `LabelContext::Column`, `Filter` or `Action`. See [Labels](../../docs/features/extensibility.md#labels).

### `async`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

Loads the rows after the page loads, in a Turbo frame. Read it with `$dataTable->getConfig()->isAsync()`.

### `async_loading`

- **type**: `string` or `AsyncLoading`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

When the frame loads its rows: `lazy` once the table scrolls into view, `eager` right after the page loads.
Pass the string or the enum case:

```php
use Kreyu\Bundle\DataTableBundle\AsyncLoading;

$resolver->setDefaults([
    'async' => true,
    'async_loading' => AsyncLoading::Eager,
]);
```

Read it with `$dataTable->getConfig()->getAsyncLoading()`. It always returns the enum.

### `parameter_names`

- **type**: `array<string, string>`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

Names of the query parameters the table reads and writes. `{name}` is replaced with the table name.
If you leave a key out, it keeps its default name:

| Key                       | Default name                       |
|---------------------------|------------------------------------|
| `page`                    | `page_<name>`                      |
| `per_page`                | `limit_<name>`                     |
| `sort`                    | `sort_<name>`                      |
| `filtration`              | `filter_<name>`                    |
| `personalization`         | `personalization_<name>`           |
| `export`                  | `export_<name>`                    |
| `column_visibility_group` | `column_visibility_group_<name>`   |
| `cursor`                  | `cursor_<name>`                    |

```php
$resolver->setDefaults([
    'parameter_names' => [
        'page' => 'p_{name}',
        'per_page' => 'size_{name}',
    ],
]);
```

If your table is named `products`, it now reads `?p_products=2&size_products=50`.
Keys you set here replace the same keys from the `defaults` configuration; the others still apply.

The eight names must differ from each other. Each one may contain only letters, digits, underscores, hyphens and colons, and must not start with a hyphen or a colon.
The filtration, personalization and export names are also form names, so Symfony Form applies the same rule.
If a name breaks a rule, building the table throws an `InvalidArgumentException`.

::: warning
Keep `{name}` in each name when one page shows two tables. Without it, both tables read the same parameters, so paging one table pages the other too.
:::

### `sorting_enabled`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `sorting_clearable`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

Set it to `false` and a sorted column only toggles between ascending and descending; the user can't clear the sorting.
See [Clearing the sorting](../../docs/features/sorting.md#clearing-the-sorting).

### `sorting_persistence_enabled`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `sorting_persistence_adapter`

- **type**: `null` or `PersistenceAdapterInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `sorting_persistence_subject_provider`

- **type**: `null` or `PersistenceSubjectProviderInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `pagination_enabled`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `pagination_persistence_enabled`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `pagination_persistence_adapter`

- **type**: `null` or `PersistenceAdapterInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `pagination_persistence_subject_provider`

- **type**: `null` or `PersistenceSubjectProviderInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `per_page_choices`

- **type**: `int[]`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

Choices of the items-per-page select. `[]` hides the select.
See [Configuring items per page](../../docs/features/pagination.md#configuring-items-per-page).

### `pagination_factory`

- **type**: `null` or `PaginationFactoryInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

See [Replacing the pagination factory](../../docs/features/pagination.md#replacing-the-pagination-factory).

### `page_visible_range`

- **type**: `int`, `0` or more
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

How many page numbers the pagination shows on each side of the current page.
See [Configuring the visible page range](../../docs/features/pagination.md#configuring-the-visible-page-range).

### `keyset`

- **type**: `bool` or `string[]`
- **default**: `false`

Doctrine ORM tables only. Previous and next links seek with a cursor instead of `OFFSET`.
`true` → the entity identifier; `['createdAt', 'id']` → these non-nullable fields of the root entity. `[]` is rejected.
See [Keyset pagination](../../docs/features/pagination.md#keyset-pagination).

### `keyset_without_count`

- **type**: `bool`
- **default**: `false`

With `keyset` on, skips the `COUNT` query: no total, no page numbers, no last-page link. Does nothing while `keyset` is `false`.
See [Skipping the count](../../docs/features/pagination.md#skipping-the-count).

### `filtration_enabled`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `filtration_persistence_enabled`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `filtration_persistence_adapter`

- **type**: `null` or `PersistenceAdapterInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `filtration_persistence_subject_provider`

- **type**: `null` or `PersistenceSubjectProviderInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `filtration_form_factory`

- **type**: `null` or `FormFactoryInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `personalization_enabled`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `personalization_persistence_enabled`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `personalization_persistence_adapter`

- **type**: `null` or `PersistenceAdapterInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `personalization_persistence_subject_provider`

- **type**: `null` or `PersistenceSubjectProviderInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `personalization_form_factory`

- **type**: `null` or `FormFactoryInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `column_visibility_groups`

- **type**: `array<string, string|TranslatableInterface>`
- **default**: `[]`

Column groups the user switches between, name → label. First = default; `[]` = off.
See [column visibility groups](../../docs/features/column-visibility-groups.md).

### `exporting_enabled`

- **type**: `bool`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `exporting_form_factory`

- **type**: `null` or `FormFactoryInterface`
- **default**: value defined in [`defaults` configuration](../configuration.md#data-table-builder-defaults)

### `group_by`

- **type**: `null`, `string` or `callable`
- **default**: `null`

Property path or callable for the group value. Shows a header row above each group, see [Grouping](../../docs/features/grouping.md).

### `row_details`

- **type**: `null` or `array`
- **default**: `null`

Content of the details row under each row, opened by a [`RowDetailsActionType`](action/row-details.md) row action. Set one of:

| Key             | Type                 | Meaning                                                        |
|-----------------|----------------------|----------------------------------------------------------------|
| `template_path` | `string`             | Template rendered with the table                               |
| `template_vars` | `array` or `\Closure` | Variables for the template; the closure gets the row data. Default `[]` |
| `url`           | `\Closure`           | Gets the row data, returns the URL loaded on first open        |

See [Row details](../../docs/features/row-details.md).
