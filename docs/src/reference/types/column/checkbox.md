<script setup>
    import ColumnTypeOptions from "./options/column.md";
</script>

# CheckboxColumnType

The [`CheckboxColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/CheckboxColumnType.php) represents a column with checkboxes, both in header and value rows.

::: info In most cases, it is not necessary to use this column type directly.
Instead, use data table builder's `addBatchAction()` method.
If at least one batch action is defined, even an invisible one, a `CheckboxColumnType` column is added to the data table.

For details, see [adding checkbox column](../../../docs/components/actions.md#adding-checkbox-column) section of the action documentation.
:::

## Options

### `identifier_name`

- **type**: `string`
- **default**: `'id'`

Name of the parameter in which batch actions get the identifiers of the checked rows. The identifiers come from the [`property_path`](#property-path), `id` by default. To send another value, set `property_path` or [`getter`](#getter), as in ["Changing identifier parameter value"](../../../docs/components/actions.md#changing-identifier-parameter-value).

For more details about this option's influence on the batch actions, see ["Changing identifier parameter name"](../../../docs/components/actions.md#changing-identifier-parameter-name) section.

## Inherited options

<ColumnTypeOptions :defaults="{
    label: `'□'`,
    property_path: `'id'`,
}" />
