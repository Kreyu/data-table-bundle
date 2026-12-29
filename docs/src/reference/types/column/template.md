<script setup>
    import ColumnTypeOptions from "./options/column.md";
</script>

# TemplateColumnType

The [`TemplateColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/TemplateColumnType.php) represents a column with value displayed as a Twig template.

## Using the Whole Row

If a cell combines several properties of the row, set [`property_path`](#property-path) to `false`.
The template then gets the row in its `data` variable, and the column needs no property of the same name:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\TemplateColumnType;

$builder->addColumn('customer', TemplateColumnType::class, [
    'property_path' => false,
    'template_path' => 'order/_customer.html.twig',
]);
```

```twig
{# templates/order/_customer.html.twig #}
{{ data.customerName }} <small>{{ data.customerEmail }}</small>
```

## Options

### `template_path`

- **type**: `string` or `callable`
- **required**

Sets the path to the template that should be rendered.
The callable gets the column data and the column, and returns the path.

### `template_vars`

- **type**: `array` or `callable`
- **default**: `[]`

Sets the variables used within the template.
The callable gets the column data and the column, and returns the array.

::: tip
`template_path` and `template_vars` are not the [`template`](#template) option every column has.
`template_path` names a template that the cell includes. It gets the column's variables plus `template_vars`.
`template` sets the column's own template, whose `value` and `header` blocks render the column.
For this type, it's `@KreyuDataTable/column/template.html.twig`, whose `value` block includes `template_path`.
:::

## Inherited options

<ColumnTypeOptions/>
