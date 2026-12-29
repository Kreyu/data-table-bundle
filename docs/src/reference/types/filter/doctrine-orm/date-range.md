<script setup>
    import FilterTypeOptions from "../options/filter.md";
    import DoctrineOrmFilterTypeOptions from "../options/doctrine-orm.md";
</script>

# Doctrine ORM DateRangeFilterType

The Doctrine ORM [`DateRangeFilterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Bridge/Doctrine/Orm/Filter/Type/DateRangeFilterType.php) represents a filter that operates on a two date values that make a range.

The active filter chip shows the dates in the current locale, e.g. in `en`:

| Range | Chip |
|-------|------|
| from and to | `Mar 5, 2025 - Mar 9, 2025` |
| same day | `Mar 5, 2025` |
| from only | `from Mar 5, 2025` |
| to only | `until Mar 9, 2025` |

Both dates are inclusive: from the start of the first day to the end of the last.

No `ext-intl` → `Y-m-d`, e.g. `2025-03-05 - 2025-03-09`.

To change it, pass your own `active_filter_formatter`:

```php
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DateRangeFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;

$builder
    ->addFilter('createdAt', DateRangeFilterType::class, [
        'active_filter_formatter' => function (FilterData $data) {
            $value = $data->getValue();

            $fromText = ($value['from'] ?? null)?->format('d.m.Y') ?? '…';
            $toText = ($value['to'] ?? null)?->format('d.m.Y') ?? '…';

            return $fromText.' – '.$toText;
        },
    ])
;
```

## Timezones

By default, the picked days start and end at midnight in PHP's default timezone.
If your users see dates in another timezone, set `view_timezone` to theirs and `model_timezone` to the one your database uses:

```php
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DateRangeFilterType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateTimeColumnType;

$builder
    ->addColumn('createdAt', DateTimeColumnType::class, [
        'timezone' => 'Europe/Prague',
    ])
    ->addFilter('createdAt', DateRangeFilterType::class, [
        'form_options' => [
            // the picked days are days in Prague
            'view_timezone' => 'Europe/Prague',
            // the database stores UTC
            'model_timezone' => 'UTC',
        ],
    ])
;
```

Picking January 5 then matches rows from `2025-01-04 23:00:00` to `2025-01-05 22:59:59` UTC, and the chip shows January 5.
An option you leave out uses PHP's default timezone.

::: warning Use these options only on columns with a time
A `DATE` column has no timezone, so leave both options out there.
:::

## Options

This filter type has no additional options.

## Inherited options

The filter always uses `Operator::Between`, or `Operator::GreaterThanEquals` and `Operator::LessThanEquals` for a range with only one date.
Setting `default_operator` or `operator_selectable` has no effect.

<FilterTypeOptions :defaults="{
    formType: 'Kreyu\\Bundle\\DataTableBundle\\Filter\\Form\\Type\\DateRangeType',
    defaultOperator: 'Kreyu\\Bundle\\DataTableBundle\\Filter\\Operator::Between',
    activeFilterFormatter: 'new DateRangeActiveFilterFormatter()'
}" />

<DoctrineOrmFilterTypeOptions/>