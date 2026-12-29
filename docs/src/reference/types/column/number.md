<script setup>
    import ColumnTypeOptions from "./options/column.md";
</script>

# NumberColumnType

The [`NumberColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/NumberColumnType.php) represents a column with value displayed as a number.

Exports write numeric strings, such as Doctrine `DECIMAL` values (`'12.50'`), as numbers, so spreadsheets get number cells.

## Options

### `use_intl_formatter`

- **type**: `bool`
- **default**: `true`

Determines whether the [Intl number formatter](https://www.php.net/manual/en/class.numberformatter.php) should be used.
Enabling this option will automatically handle the formatting based on the locale set in the application.
For example, value `123456.78` will be rendered differently:

- `123,456.78` when using `en` locale;
- `123 456,78` when using `pl` locale;
- etc.

Text that isn't a number is rendered as is, for example `12 pcs` returned by the [`formatter`](#formatter) option.
Numbers and numeric text (`'12.50'`) that a `formatter` returns are still formatted.

### `intl_formatter_options`

- **type**: `array`
- **default**: `['attrs' => [], 'style' => 'decimal']`

Configures the [Intl number formatter](https://www.php.net/manual/en/class.numberformatter.php) if used.
For example, to limit decimal places to two:

```php
$builder
    ->addColumn('price', NumberColumnType::class, [
        'intl_formatter_options' => [
            'attrs' => [
                // https://www.php.net/manual/en/class.numberformatter.php#numberformatter.constants.max-fraction-digits
                'max_fraction_digit' => 2,
            ],
        ],
    ])
;
```

For more details, see:
- [Intl number formatter documentation](https://www.php.net/manual/en/class.numberformatter.php)
- [Twig `format_number` filter documentation](https://twig.symfony.com/doc/3.x/filters/format_number.html)

## Inherited options

<ColumnTypeOptions/>
