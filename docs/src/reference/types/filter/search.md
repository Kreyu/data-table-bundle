<script setup>
    import FilterTypeOptions from "./options/filter.md";
</script>

# SearchFilterType

The [`SearchFilterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Filter/Type/SearchFilterType.php) represents a special filter that is rendered on the outside of filtering form as a search input.

![Search filter type](/search_filter_type.png)

The search runs when the user presses Enter or clicks the search button next to the input. The button shows a magnifier icon, or "Search" in the base theme, and has the label "Search" for screen readers.

In browser tests, find the input by `data-testid="kreyu-search-input"` and the button by `data-testid="kreyu-search-submit"`.

## Adding the search handler

Instead of using this filter, you can use the `setSearchHandler()` method:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->setSearchHandler(function (ProxyQueryInterface $query, string $search) {
            // ...
        });
    }
}
```

Defining a search handler automatically adds search filter. 

To disable this behavior, use the `setAutoAddingSearchFilter()` method: 

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->setAutoAddingSearchFilter(false);
    }
}
```

To override configuration of the automatically added filter, you can add search filter manually with the same name.
Your filter replaces the automatic one, so pass the `handler` option too:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\SearchFilterType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        // Set "__search" as filter name or use constant:
        $builder->addFilter(DataTableBuilderInterface::SEARCH_FILTER_NAME, SearchFilterType::class, [
            // ...
        ]);
    }
}
```

## Options

### `handler`

- **type**: `callable`

This option is required.

Sets callable that operates on the query passed as a first argument.
The callable gets the query, the search text and the filter:

```php
use Kreyu\Bundle\DataTableBundle\Filter\Type\SearchFilterType;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;

$builder
    ->addFilter('search', SearchFilterType::class, [
        'handler' => function (ProxyQueryInterface $query, string $search): void {
            // ...
        },
    ])
;
```

## Inherited options

The `Search...` placeholder stays when you pass your own `form_options`, unless you set `attr.placeholder`.

<FilterTypeOptions :defaults="{
    label: 'false',
    formType: 'Symfony\\Component\\Form\\Extension\\Core\\Type\\SearchType',
    formOptions: `['attr' => ['placeholder' => 'Search...']]`
}" />
