<script setup>
const props = defineProps({
    defaults: {
        type: Object,
        default: {
            label: 'null',
            property_path: 'null',
        },
    },
    excludedOptions: {
        type: Array,
        default: ['test'],
    },
})
</script>

### `label`

- **type**: `null`, `string` or `Symfony\Contracts\Translation\TranslatableInterface`
- **default**: `{{ defaults.label }}` 

Sets the label that will be used in column header and personalization column list.

When value equals `null`, a sentence cased column name is used as a label, for example:

| Column name | Guessed label |
|-------------|---------------|
| name        | Name          |
| firstName   | First name    |

A `TranslatableInterface` label brings its own domain and parameters, so `header_translation_domain` and `header_translation_parameters` don't apply to it.

### `header_translation_domain`

- **type**: `null`, `false` or `string`
- **default**: `null`

Sets the translation domain used when translating the column header.  
Setting the option to `false` disables its translation.
If `null`, the column uses the data table's `translation_domain` option.

### `header_translation_parameters`

- **type**: `null` or `array`
- **default**: `[]`

Sets the parameters used when translating the column header.
`null` works like `[]`.

### `value_translation_key`

- **type**: `null` or `string`
- **default**: `null`

Sets the translation key used when translating the column value.
It has no effect while [`value_translation_domain`](#value-translation-domain) is `false`, so set both:

```php
$builder->addColumn('months', options: [
    'value_translation_key' => 'number_of_months',
    'value_translation_domain' => 'product',
    'value_translation_parameters' => fn (int $value) => [
        'months' => $value,
    ],
]);
```

When translation key is not given, but translation domain is, the column value is used as the translation key.

For more details, see [translating column values](../../../../docs/components/columns.md#translating-column-values) section.

### `value_translation_domain`

- **type**: `null`, `false` or `string`
- **default**: `{{ defaults.value_translation_domain ?? 'false' }}`

Sets the translation domain used when translating the column value.  
Setting the option to `false` disables its translation.
If `null`, the column uses the data table's `translation_domain` option.

### `value_translation_parameters`

- **type**: `array` or `callable` that returns an array
- **default**: `[]`

Sets the parameters used when translating the column value.

If given the callable, it will receive two arguments:
- column data, the value returned by the property accessor or getter, before the `formatter` option runs;
- row data, the object or array of the whole row;

```php
// Assume the data table of User entities
$builder->addColumn('firstName', options: [
    'value_translation_parameters' => function (string $firstName, User $user) {
        return [...];
    },
]);
```

`ColumnValueView` gets the array the callable returns.

### `property_path`

- **type**: `null`, `bool`, `string` or `Symfony\Component\PropertyAccess\PropertyPathInterface`
- **default**: `{{ defaults.property_path }}`

Sets the property path used by the [PropertyAccessor](https://symfony.com/doc/current/components/property_access.html) to retrieve column value of each row.  
`false` disables the property accessor. The column then gets the whole row data.

```php
$builder
    ->addColumn('category', TextColumnType::class, [
        'property_path' => 'category.name',
    ])
;
```

When value equals `null`, the column name is used as a property path.

### `property_accessor`

- **type**: `Symfony\Component\PropertyAccess\PropertyAccessorInterface`
- **default**: the result of `PropertyAccess::createPropertyAccessor()`

Sets the property accessor that reads the [`property_path`](#property-path) from each row.

### `getter`

- **type**: `null` or `callable`
- **default**: `null`

When provided, this callable will be invoked to read the value from the underlying object that will be used within the column.
This disables the [PropertyAccessor](https://symfony.com/doc/current/components/property_access.html), described in the [property_path](#property-path) option.
The callable gets the row data, the column and the column options.

```php
$builder
    ->addColumn('category', TextColumnType::class, [
        'getter' => fn (Product $product) => $product->getCategory(),
    ])
;
```

### `sort`

- **type**: `bool` or `string`
- **default**: `false` - the sortable behavior is disabled

Sets the sort field used by the sortable behavior. Setting the option to:
- `true` - enables column sorting and uses the column name as a sort field name;
- `false` - disables column sorting;
- string - defines sort property path;

### `filter`

- **type**: `null` or `string`
- **default**: `null` - the column has no header filter

Filter type FQCN rendered in the column header. Adds a filter named after the column to the filtration form.
See [column header filters](../../../../docs/features/filtering.md#column-header-filters).

```php
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;

$builder
    ->addColumn('name', TextColumnType::class, [
        'filter' => StringFilterType::class,
    ])
;
```

### `filter_options`

- **type**: `array`
- **default**: `[]`

Options passed to the [`filter`](#filter) type, e.g. `operator_selectable` or `default_operator`.

### `template`

- **type**: `string`
- **default**: the type's own template, named after the type: `@KreyuDataTable/column/number.html.twig` for `NumberColumnType`, `@KreyuDataTable/column/date_time.html.twig` for `DateTimeColumnType`, `@KreyuDataTable/column/column.html.twig` for `ColumnType`

Sets the Twig template that renders the column.
Its `value` block renders the cell content, and its `header` block renders the column header.

To change one column, extend the type's template and override a block. <code v-pre>{{ parent() }}</code> renders the original output:

```twig
{# templates/data_table/column/quantity.html.twig #}
{% extends '@KreyuDataTable/column/number.html.twig' %}

{% block value %}
    {{ parent() }} pcs
{% endblock %}
```

```php
$builder
    ->addColumn('quantity', NumberColumnType::class, [
        'template' => 'data_table/column/quantity.html.twig',
    ])
;
```

**Pass the template's full path, inside `data_table/column/` or `@KreyuDataTable/column/`.** Subdirectories work: `data_table/column/admin/quantity.html.twig`.
Other paths fail when the column is built, with the place to move the file to:
`Template "column/quantity.html.twig" is outside the column template directories "data_table/column/" and "@KreyuDataTable/column/". Move it to "data_table/column/quantity.html.twig".`

> If no template is found, rendering fails with a `Twig\Error\LoaderError` that lists every path it tried.

Its `value` block gets the [column value variables](../../../twig.md#column-value-variables), and its `header` block gets the [column header variables](../../../twig.md#column-header-variables).

> Themes replace a template with their copy, for example `templates/data_table/theme/bootstrap_5/column/quantity.html.twig` on `bootstrap_5`. See [Column templates](../../../../docs/features/theming.md#column-templates).
> `{% extends '@KreyuDataTable/column/number.html.twig' %}` renders the number template of the table's theme, so `quantity` stays right-aligned on `bootstrap_5`.

<span v-if="!excludedOptions.includes('formatter')">

### `formatter`

- **type**: `null` or `callable`
- **default**: `null`

Formats the value to the desired string.
The callable gets the column data, the row data, the column and the column options. `null` values skip the formatter.

```php
$builder
    ->addColumn('quantity', NumberColumnType::class, [
        'formatter' => function (float $value, Product $product, ColumnInterface $column, array $options) {
            return number_format($value, 2) . $product->getUnit();
        },
    ])
;
```

</span>

### `export`

- **type**: `bool` or `array`
- **default**: `false`

This option accepts an array of options available for the column type.
It is used to differentiate options for regular rendering, and excel rendering.

For example, if you wish to display quantity column with "Quantity" label, but export with a "Qty" header:

```php
$builder
    ->addColumn('quantity', NumberColumnType::class, [
        'label' => 'Quantity',
        'header_translation_domain' => 'product',
        'export' => [
            'label' => 'Qty',
            // rest of the options are inherited, therefore "header_translation_domain" equals "product", etc.
        ],
    ])
;
```

Rest of the options are inherited from the column options.

Besides the options on this page, exports read these ones:

| Column type | Options |
|-------------|---------|
| `BooleanColumnType` | `label_true`, `label_false` |
| `CollectionColumnType` | `entry_type`, `entry_options`, `separator` |
| `DateColumnType`, `DateTimeColumnType` | `format`, `timezone` |
| `DatePeriodColumnType` | `format`, `timezone`, `separator` |
| `HtmlColumnType` | `strip_tags`, `allowed_tags` |
| `MoneyColumnType` | `divisor` |

Exports translate the header and the value like the page does.

Setting this option to `true` automatically copies the column options as the export column options.  
Setting this option to `false` excludes the column from the exports.

### `header_attr`

- **type**: `array`
- **default**: `[]`

If you want to add extra attributes to an HTML column header representation (`<th>`) you can use the `header_attr` option.
It's an associative array with HTML attributes as keys.
This can be useful when you need to set a custom class for a column:

```php
$builder
    ->addColumn('quantity', NumberColumnType::class, [
        'header_attr' => [
            'class' => 'text-end',
        ],
    ])
;
```

### `value_attr`

- **type**: `array` or `callable`
- **default**: `[]`

To add extra attributes to the column value's HTML element (the element inside `<td>`), use the `value_attr` option.
To set attributes on the `<td>` itself, use [`value_cell_attr`](#value-cell-attr).
It's an associative array with HTML attributes as keys.
This can be useful when you need to set a custom class for a column:

```php
$builder
    ->addColumn('quantity', NumberColumnType::class, [
        'value_attr' => [
            'class' => 'text-end',
        ],
    ])
;
```

You can pass a `callable` to perform a dynamic attribute generation. It gets the column data and the row data:

```php
$builder
    ->addColumn('quantity', NumberColumnType::class, [
        'value_attr' => function (int $quantity, Product $product) {
            return [
                'class' => $quantity === 0 && !$product->isDisabled() ? 'text-danger' : '',
            ];
        },
    ])
;
``` 

### `value_cell_attr`

- **type**: `array` or `callable`
- **default**: `[]`

Extra HTML attributes for the value cell (`<td>`).

```php
$builder
    ->addColumn('quantity', NumberColumnType::class, [
        'value_cell_attr' => [
            'class' => 'text-end',
        ],
    ])
;
```

If you pass a `callable`, it gets the column data and the row data:

```php
$builder
    ->addColumn('quantity', NumberColumnType::class, [
        'value_cell_attr' => fn (int $quantity, Product $product) => [
            'class' => $quantity === 0 ? 'table-danger' : '',
        ],
    ])
;
```

### `priority`

- **type**: `integer`
- **default**: `0`

Columns are rendered in the same order as they are included in the data table.
This option changes the column rendering priority, allowing you to display columns earlier or later than their original order.

The higher this priority, the earlier the column will be rendered.
Priority can also be negative. Columns with the same priority keep their original order.

**Note**: column priority can be changed by the [personalization feature](../../../../docs/features/personalization.md).

### `visible`

- **type**: `bool`
- **default**: `true`

Determines whether the column is visible to the user.

**Note**: column visibility can be changed by the [personalization feature](../../../../docs/features/personalization.md).

### `personalizable`

- **type**: `bool`
- **default**: `true`

Determines whether the column is personalizable.
The non-personalizable columns are not modifiable by the [personalization feature](../../../../docs/features/personalization.md).

### `column_visibility_groups`

- **type**: `string[]`
- **default**: `[]`

Names of the [column visibility groups](../../../../docs/features/column-visibility-groups.md) that show the column. `[]` = shown in every group.
