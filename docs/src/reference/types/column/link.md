<script setup>
    import ColumnTypeOptions from "./options/column.md";
    import TurboPrefetchingSection from "./../../../shared/turbo-prefetching.md";
</script>

# LinkColumnType

The [`LinkColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/LinkColumnType.php) represents a column with value displayed as a link.

## Prefetching

<TurboPrefetchingSection>

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\LinkColumnType;

$builder->addColumn('show', LinkColumnType::class, [
    'value_attr' => [
        // note that this "false" should be string, not a boolean
        'data-turbo-prefetch' => 'false',
    ],
]);
```

</TurboPrefetchingSection>


## Options

### `href`

- **type**: `null`, `string` or `callable`
- **default**: `null`, the link renders `#` without a [`route`](#route)

Sets the value that will be used as a [href attribute](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/a#attr-href).
To link to a page of your app, use [`route`](#route) instead.

The callback will always receive three arguments:

- first represents a data of the column
- second represents a data of the row
- third is always an instance of the column

```php
use App\Entity\Product;
use Kreyu\Bundle\DataTableBundle\Column\Type\LinkColumnType;

$builder
    ->addColumn('manufacturer', LinkColumnType::class, [
        'href' => fn (string $manufacturer, Product $product) => $product->getManufacturerUrl(),
    ])
;
```

### `route`

- **type**: `null`, `string` or `\Closure`
- **default**: `null`

Route name to generate the link from.
A closure gets the same arguments as in [`href`](#href) and returns a route name.

::: warning
Set either `href` or `route`. Setting both throws a `LogicException`.
:::

### `route_params`

- **type**: `array`, `true` or `\Closure`
- **default**: `[]`

Parameters for the route set in [`route`](#route). A closure gets the same arguments as in [`href`](#href) and returns the parameters.
Set it to `true` to pass the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-batch-and-global-actions).

Let's assume, that we're displaying a list of products, and each product has one category:

```php
use App\Entity\Category;
use App\Entity\Product;
use Kreyu\Bundle\DataTableBundle\Column\Type\LinkColumnType;

$builder
    ->addColumn('category', LinkColumnType::class, [
        'route' => 'product_category_show',
        'route_params' => fn (Category $category, Product $product) => [
            'product' => $product->getId(),
            'category' => $category->getId(),
        ],
    ])
;
```

### `target`

- **type**: `null`, `string` or `callable`
- **default**: `null`, the link renders without a `target` attribute

Sets the value that will be used as a [target attribute](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/a#attr-target). 
Similar to [`href`](#href) option, you can pass a callable that receives three arguments.

## Inherited options

<ColumnTypeOptions/>
