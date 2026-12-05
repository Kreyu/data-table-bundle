<script setup>
    import ColumnTypeOptions from "./options/column.md";
</script>

# BooleanColumnType

[`BooleanColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/BooleanColumnType.php) represents a column with value displayed as a "yes" or "no".

## Options

### `label_true`

- **type**: `string` or `Symfony\Contracts\Translation\TranslatableInterface`
- **default**: `'Yes'`

Sets the value that will be displayed if value is truthy.

### `label_false`

- **type**: `string` or `Symfony\Contracts\Translation\TranslatableInterface`
- **default**: `'No'`

Sets the value that will be displayed if row value is falsy.

Exports write the same labels, translated with `value_translation_domain`.
A `null` value means the value is unknown, so the cell stays empty, both in the table and in exports.

## Inherited options

<ColumnTypeOptions :defaults="{
    label: 'null',
    property_path: 'null',
    value_translation_domain: `'KreyuDataTable'`,
}" />
