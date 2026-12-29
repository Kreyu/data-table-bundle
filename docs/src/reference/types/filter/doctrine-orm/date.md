<script setup>
    import FilterTypeOptions from "../options/filter.md";
    import DoctrineOrmFilterTypeOptions from "../options/doctrine-orm.md";
</script>

# Doctrine ORM DateFilterType

The Doctrine ORM [`DateFilterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Bridge/Doctrine/Orm/Filter/Type/DateFilterType.php) represents a filter that operates on a date (without time) values.

::: warning Use it only on `DATE` columns
The filter compares the column with midnight of the picked day. On a column that also stores a time, "equals March 5" misses `2025-03-05 10:00`, and so does "less than or equals March 5".
For these columns, use [`DateRangeFilterType`](date-range.md) to match whole days, or [`DateTimeFilterType`](date-time.md) to match an exact time.
:::

The active filter chip shows the date in the current locale, e.g. `Mar 5, 2025` in `en`.

- No `ext-intl` → `2025-03-05` (`Y-m-d`)
- `input_format` set in `form_options` → that format

To change it, pass your own `active_filter_formatter`:

```php
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DateFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;

$builder
    ->addFilter('createdAt', DateFilterType::class, [
        'active_filter_formatter' => fn (FilterData $data) => $data->getValue()->format('d.m.Y'),
    ])
;
```

## Options

This filter type has no additional options.

## Inherited options

The `form_options` default applies only while `form_type` stays `DateType`. Keys you pass win.

<FilterTypeOptions :defaults="{
    formType: 'Symfony\\Component\\Form\\Extension\\Core\\Type\\DateType',
    formOptions: `['widget' => 'single_text']`,
    supportedOperators: '[Operator::Equals, Operator::NotEquals, Operator::GreaterThan, Operator::GreaterThanEquals, Operator::LessThan, Operator::LessThanEquals]',
    activeFilterFormatter: 'new DateActiveFilterFormatter()'
}" />

<DoctrineOrmFilterTypeOptions/>