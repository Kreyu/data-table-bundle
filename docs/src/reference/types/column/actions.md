<script setup>
    import ColumnTypeOptions from "./options/column.md";
</script>

# ActionsColumnType

The [`ActionsColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/ActionsColumnType.php) represents a column that contains row actions.

::: info In most cases, it is not necessary to use this column type directly.
Instead, use data table builder's `addRowAction()` method.
If at least one row action is defined, even an invisible one, an `ActionsColumnType` column is added to the data table.
:::

## Options

### `actions`

- **type**: `array` of action arrays, `ActionBuilderInterface` or `ActionInterface` objects
- **default**: `[]`

This option contains a list of actions. Each action array consists of _three_ options:

> #### `type`
> 
> - **type**: `string`
> - **required**
> 
> Fully qualified class name of the [action type](../action.md).
> <br/><br/>
> 
> #### `type_options`
> 
> - **type**: `array`
> - **default**: `[]`  
> 
> Options passed to the action type.
> <br/><br/>
> 
> #### `visible`
> 
> - **type**: `bool` or `callable`
> - **default**: `true`

Determines whether the action should be visible.
The callable gets the column value, which is the whole row data by default, and returns a `bool`.

Example usage:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;
use Kreyu\Bundle\DataTableBundle\Column\Type\ActionsColumnType;

$builder
    ->addColumn('actions', ActionsColumnType::class, [
        'actions' => [
            'show' => [
                'type' => ButtonActionType::class,
                'type_options' => [
                    'href' => function (Product $product): string {
                        return $this->urlGenerator->generate('product_show', [
                            'id' => $product->getId(),
                        ]);
                    },
                ],
                'visible' => function (Product $product): bool {
                    return $product->isActive();
                }
            ],
        ],
    ])
;
```

## Inherited options

<ColumnTypeOptions :defaults="{
    label: `new TranslatableMessage('Actions', domain: 'KreyuDataTable')`,
    property_path: `false`,
}" />
