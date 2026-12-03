<script setup>
    import ColumnTypeOptions from "./options/column.md";
</script>

# DatePeriodColumnType

The [`DatePeriodColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/DatePeriodColumnType.php) represents a column with a date period value displayed as a range of two dates.
A period built with a number of recurrences instead of an end date ends at its last date.

## Options

### `format`

- **type**: `string`
- **default**: `'d.m.Y'`

The format specifier is the same as supported by [date](https://www.php.net/date).

### `timezone`

- **type**: `null`, `false`, `string` or `\DateTimeZone`
- **default**: `null`

A timezone used to render the dates as string.
When the option is `null`, the dates use Twig's default timezone (`twig.date.timezone`), in the table and in exports. Set it to `false` to keep the timezone of each date.

### `separator`

- **type**: `null` or `string`
- **default**: `' - '`

Separator to display between the dates.

## Inherited options

<ColumnTypeOptions/>
