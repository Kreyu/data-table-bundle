<script setup>
    import ActionTypeOptions from "./options/action.md";
</script>

# RowDetailsActionType

The [`RowDetailsActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/RowDetailsActionType.php) renders a button that opens and closes the row's details row.
Use it as a row action on a table with the `row_details` option, see [Row details](../../../docs/features/row-details.md).
Anywhere else it throws a `LogicException`.
Its parent is [`ButtonActionType`](button.md), so it looks like the theme's other buttons.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\RowDetailsActionType;

$builder->addRowAction('details', RowDetailsActionType::class);
```

## Options

This action type has no additional options. `href`, `route`, `route_params` and `target` from [`ButtonActionType`](button.md) are ignored.

## Inherited options

<ActionTypeOptions/>

The `label` defaults to "Details", translated in the `KreyuDataTable` domain.
