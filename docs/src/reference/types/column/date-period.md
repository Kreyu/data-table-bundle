<script setup>
    import ColumnTypeOptions from "./options/column.md";
</script>

# DatePeriodColumnType

[`DatePeriodColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/DatePeriodColumnType.php) represents a column with a date period value displayed as a range of two dates.
Periods built with a number of recurrences instead of an end date end at their last date.

## Options

### `format`

- **type**: `string`
- **default**: `'d.m.Y'`, from [`defaults.date_format`](../../configuration.md#data-table-builder-defaults)

The format specifier is the same as supported by [date](https://www.php.net/date).
See [Formatting dates](../../../docs/components/columns.md#formatting-dates).

### `timezone`

- **type**: `null`, `false`, `string` or `\DateTimeZone`
- **default**: `null`

Timezone used to render the dates as strings.
If `null`, the dates use Twig's default timezone (`twig.date.timezone`), in the table and in exports. Set it to `false` to keep each date's own timezone.

### `separator`

- **type**: `null` or `string`
- **default**: `' - '`

Separator to display between the dates.

## Inherited options

<ColumnTypeOptions/>
