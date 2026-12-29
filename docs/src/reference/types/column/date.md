<script setup>
    import ColumnTypeOptions from "./options/column.md";
</script>

# DateColumnType

The [`DateColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/DateColumnType.php) represents a column with value displayed as a date.

This column type works exactly like [`DateTimeColumnType`](date-time.md), but has a different default format.

## Options

### `format`

- **type**: `string`
- **default**: `'d.m.Y'`, from [`defaults.date_format`](../../configuration.md#data-table-builder-defaults)

The format specifier is the same as supported by [date](https://www.php.net/date).
See [Formatting dates](../../../docs/components/columns.md#formatting-dates).

### `timezone`

- **type**: `null`, `false`, `string` or `\DateTimeZone`
- **default**: `null`

Timezone used to render the date time as string.
If `null`, the date uses Twig's default timezone (`twig.date.timezone`), in the table and in exports. Set it to `false` to keep the date's own timezone.

## Inherited options

<ColumnTypeOptions/>
