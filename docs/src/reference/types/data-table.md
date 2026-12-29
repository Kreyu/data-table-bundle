# DataTable type

[`DataTableType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Type/DataTableType.php) represents a base data table, and should be used as a base for every data table defined in the system.

## Options

### `title`

- **type**: `null`, `string` or `TranslatableInterface`
- **default**: `null`

Title of the data table, rendered in the action bar: as an `<h6>` in `bootstrap_5` and `tabler`, as an `<h2>` in the other themes.

### `title_translation_parameters`

- **type**: `array`
- **default**: `[]`

Parameters used in title translation.

### `translation_domain`

- **type**: `null`, `bool` or `string`
- **default**: `null`

Translation domain used in translatable strings in the data table. Columns, filters and actions without their own translation domain use it too.
If `false`, the translation is disabled.

### `themes`

- **type**: `null` or `string[]`
- **default**: `['@KreyuDataTable/theme/base.html.twig', '@KreyuDataTable/theme/icons_none.html.twig']`, from [`defaults.theme`, `defaults.icons` and `defaults.themes`](../configuration.md#data-table-builder-defaults)

Themes to apply for the data table, in order. If the list leaves out `base.html.twig`, it's added in front.

### `form_themes`

- **type**: `string[]`
- **default**: `[]`, from [`defaults.form_themes`](../configuration.md#data-table-builder-defaults)

Your form themes for the table's forms: filters dialog, header filters, search, export and personalization. They're applied after the data table theme, so their blocks win.

```php
$builder = $this->createDataTableBuilder($query, [
    'form_themes' => ['form/date_range_theme.html.twig'],
]);
```

See [Your form themes](../../docs/features/theming.md#your-form-themes).

### `column_factory`

- **type**: `null` or `ColumnFactoryInterface`
- **default**: `kreyu_data_table.column.factory` service, from [`defaults.column_factory`](../configuration.md#data-table-builder-defaults)

### `filter_factory`

- **type**: `null` or `FilterFactoryInterface`
- **default**: `kreyu_data_table.filter.factory` service, from [`defaults.filtration.filter_factory`](../configuration.md#data-table-builder-defaults)

### `action_factory`

- **type**: `null` or `ActionFactoryInterface`
- **default**: `kreyu_data_table.action.factory` service, from [`defaults.action_factory`](../configuration.md#data-table-builder-defaults)

### `exporter_factory`

- **type**: `null` or `ExporterFactoryInterface`
- **default**: `kreyu_data_table.exporter.factory` service, from [`defaults.exporting.exporter_factory`](../configuration.md#data-table-builder-defaults)

### `request_handler`

- **type**: `null` or `RequestHandlerInterface`
- **default**: `RequestHandlerInterface` service, from [`defaults.request_handler`](../configuration.md#data-table-builder-defaults)

### `label_strategy`

- **type**: `null` or `LabelStrategyInterface`
- **default**: `kreyu_data_table.label_strategy.sentence` service, from [`defaults.label_strategy`](../configuration.md#data-table-builder-defaults)

Turns column, filter and action names into labels when they have no `label` option.
`getLabel(string $name, LabelContext $context)` gets the name and what the label is for: `LabelContext::Column`, `Filter` or `Action`. See [Labels](../../docs/features/extensibility.md#labels).

### `async`

- **type**: `bool`
- **default**: `false`, from [`defaults.async`](../configuration.md#data-table-builder-defaults)

Loads the rows after the page loads, in a Turbo frame. Read it with `$dataTable->getConfig()->isAsync()`.

### `async_loading`

- **type**: `string` or `AsyncLoading`
- **default**: `lazy`, from [`defaults.async_loading`](../configuration.md#data-table-builder-defaults)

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
- **default**: from [`defaults.parameter_names`](../configuration.md#data-table-builder-defaults)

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
| `select_all`              | `select_all_<name>`                |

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

The nine names must differ from each other. Each one may contain only letters, digits, underscores, hyphens and colons, and must not start with a hyphen or a colon.
The filtration, personalization and export names are also form names, so Symfony Form applies the same rule.
If a name breaks a rule or a key isn't in the table above, building the table throws an `InvalidArgumentException`.

::: warning
Keep `{name}` in each name when one page shows two tables. Without it, both tables read the same parameters, so paging one table pages the other too.
:::

### `batch_remember_selection`

- **type**: `bool`
- **default**: `true`, from [`defaults.batch.remember_selection`](../configuration.md#data-table-builder-defaults)

Keeps ticked rows when the user changes the page, the sorting or the filters, and offers "Select all" for every matching row.
If `false`, users select rows on one page at a time:

```php
$resolver->setDefaults([
    'batch_remember_selection' => false,
]);
```

See [Selecting rows across pages](../../docs/components/actions.md#selecting-rows-across-pages).

### `sorting_enabled`

- **type**: `bool`
- **default**: `true`, from [`defaults.sorting.enabled`](../configuration.md#data-table-builder-defaults)

### `sorting_clearable`

- **type**: `bool`
- **default**: `true`, from [`defaults.sorting.clearable`](../configuration.md#data-table-builder-defaults)

Set it to `false` and a sorted column only toggles between ascending and descending; the user can't clear the sorting.
See [Clearing the sorting](../../docs/features/sorting.md#clearing-the-sorting).

### `sorting_persistence_enabled`

- **type**: `bool`
- **default**: `false`, from [`defaults.sorting.persistence_enabled`](../configuration.md#data-table-builder-defaults)

### `sorting_persistence_adapter`

- **type**: `null` or `PersistenceAdapterInterface`
- **default**: the bundle's cache adapter, from [`defaults.sorting.persistence_adapter`](../configuration.md#data-table-builder-defaults)

### `sorting_persistence_subject_provider`

- **type**: `null` or `PersistenceSubjectProviderInterface`
- **default**: the default subject provider, from [`defaults.sorting.persistence_subject_provider`](../configuration.md#data-table-builder-defaults)

### `pagination_enabled`

- **type**: `bool`
- **default**: `true`, from [`defaults.pagination.enabled`](../configuration.md#data-table-builder-defaults)

### `pagination_persistence_enabled`

- **type**: `bool`
- **default**: `false`, from [`defaults.pagination.persistence_enabled`](../configuration.md#data-table-builder-defaults)

### `pagination_persistence_adapter`

- **type**: `null` or `PersistenceAdapterInterface`
- **default**: the bundle's cache adapter, from [`defaults.pagination.persistence_adapter`](../configuration.md#data-table-builder-defaults)

### `pagination_persistence_subject_provider`

- **type**: `null` or `PersistenceSubjectProviderInterface`
- **default**: the default subject provider, from [`defaults.pagination.persistence_subject_provider`](../configuration.md#data-table-builder-defaults)

### `per_page`

- **type**: `null` or `int`
- **default**: `25`, from [`defaults.pagination.per_page`](../configuration.md#data-table-builder-defaults)

Rows on a page until the user picks another limit. `null` shows every row on one page.
See [Default pagination](../../docs/features/pagination.md#default-pagination).

### `per_page_choices`

- **type**: `int[]`
- **default**: `[10, 25, 50, 100]`, from [`defaults.pagination.per_page_choices`](../configuration.md#data-table-builder-defaults)

Choices of the items-per-page select. The default page size is always one of them. `[]` hides the select.
See [Configuring items per page](../../docs/features/pagination.md#configuring-items-per-page).

### `pagination_factory`

- **type**: `null` or `PaginationFactoryInterface`
- **default**: `kreyu_data_table.pagination.factory` service, from [`defaults.pagination.pagination_factory`](../configuration.md#data-table-builder-defaults)

See [Replacing the pagination factory](../../docs/features/pagination.md#replacing-the-pagination-factory).

### `page_visible_range`

- **type**: `int`, `0` or more
- **default**: `3`, from [`defaults.pagination.page_visible_range`](../configuration.md#data-table-builder-defaults)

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
- **default**: `true`, from [`defaults.filtration.enabled`](../configuration.md#data-table-builder-defaults)

### `filtration_persistence_enabled`

- **type**: `bool`
- **default**: `false`, from [`defaults.filtration.persistence_enabled`](../configuration.md#data-table-builder-defaults)

### `filtration_persistence_adapter`

- **type**: `null` or `PersistenceAdapterInterface`
- **default**: the bundle's cache adapter, from [`defaults.filtration.persistence_adapter`](../configuration.md#data-table-builder-defaults)

### `filtration_persistence_subject_provider`

- **type**: `null` or `PersistenceSubjectProviderInterface`
- **default**: the default subject provider, from [`defaults.filtration.persistence_subject_provider`](../configuration.md#data-table-builder-defaults)

### `filtration_form_factory`

- **type**: `null` or `FormFactoryInterface`
- **default**: `form.factory` service, from [`defaults.filtration.form_factory`](../configuration.md#data-table-builder-defaults)

### `personalization_enabled`

- **type**: `bool`
- **default**: `false`, from [`defaults.personalization.enabled`](../configuration.md#data-table-builder-defaults)

### `personalization_persistence_enabled`

- **type**: `bool`
- **default**: `false`, from [`defaults.personalization.persistence_enabled`](../configuration.md#data-table-builder-defaults)

### `personalization_persistence_adapter`

- **type**: `null` or `PersistenceAdapterInterface`
- **default**: the bundle's cache adapter, from [`defaults.personalization.persistence_adapter`](../configuration.md#data-table-builder-defaults)

### `personalization_persistence_subject_provider`

- **type**: `null` or `PersistenceSubjectProviderInterface`
- **default**: the default subject provider, from [`defaults.personalization.persistence_subject_provider`](../configuration.md#data-table-builder-defaults)

### `personalization_form_factory`

- **type**: `null` or `FormFactoryInterface`
- **default**: `form.factory` service, from [`defaults.personalization.form_factory`](../configuration.md#data-table-builder-defaults)

### `column_visibility_groups`

- **type**: `array<string, string|TranslatableInterface>`
- **default**: `[]`

Column groups the user switches between, name → label. First = default; `[]` = off.
See [column visibility groups](../../docs/features/column-visibility-groups.md).

### `exporting_enabled`

- **type**: `bool`
- **default**: `true`, from [`defaults.exporting.enabled`](../configuration.md#data-table-builder-defaults)

### `exporting_form_factory`

- **type**: `null` or `FormFactoryInterface`
- **default**: `form.factory` service, from [`defaults.exporting.form_factory`](../configuration.md#data-table-builder-defaults)

### `group_by`

- **type**: `null`, `string` or `callable`
- **default**: `null`

Property path or callable for the group value. Shows a header row above each group, see [Grouping](../../docs/features/grouping.md).

### `row_details`

- **type**: `null` or `array`
- **default**: `null`

Content of the details row under each row, opened by a [`RowDetailsActionType`](action/row-details.md) row action. Set one of `template_path` or `url`; both or neither throws an `InvalidOptionsException`:

| Key             | Type                 | Meaning                                                        |
|-----------------|----------------------|----------------------------------------------------------------|
| `template_path` | `string`             | Template rendered with the table                               |
| `template_vars` | `array` or `\Closure` | Variables for the template; the closure gets the row data. Default `[]` |
| `url`           | `\Closure`           | Gets the row data, returns the URL loaded on first open        |

See [Row details](../../docs/features/row-details.md).
