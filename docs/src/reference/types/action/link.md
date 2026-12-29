<script setup>
    import ActionTypeOptions from "./options/action.md";
    import TurboPrefetchingSection from "./../../../shared/turbo-prefetching.md";
</script>

# LinkActionType

The [`LinkActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/LinkActionType.php) represents an action rendered as a simple link.

## Prefetching

<TurboPrefetchingSection>

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder->addRowAction('show', LinkActionType::class, [
    'attr' => [
        // note that this "false" should be string, not a boolean
        'data-turbo-prefetch' => 'false',
    ],
]);
```

</TurboPrefetchingSection>

## Options

### `href`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`, which renders `href="#"` unless [`route`](#route) is set

Value of the action link's [href attribute](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/a#attr-href).
Use [`route`](#route) and [`route_params`](#route-params) instead to skip injecting the URL generator.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder
    ->addAction('back', LinkActionType::class, [
        'href' => $this->urlGenerator->generate('category_index'),
    ])
;
```

When using the `LinkActionType` as a [row action](../../../docs/components/actions.md), you can provide a closure
that gets the row data and the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-row-action-links) and returns a string.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder
    ->addRowAction('edit', LinkActionType::class, [
        'href' => function (Category $category, array $query) {
            return $this->urlGenerator->generate('category_edit', [
                ...$query,
                'id' => $category->getId(),
            ]);
        },
    ])
;
```

### `route`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`

Route name to generate the `href` from.

::: warning
Set either `href` or `route`. Setting both throws a `LogicException`.
:::

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder
    ->addAction('back', LinkActionType::class, [
        'route' => 'category_index',
    ])
;
```

As a row action, a closure gets the row data and the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-row-action-links) and returns a route name.

### `route_params`

- **type**: `array`, `true` or `\Closure`
- **default**: `[]`

Parameters for the route set in [`route`](#route). In row actions, entries without a key are [names of row properties](../../../docs/components/actions.md#linking-to-a-route):

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder
    ->addRowAction('edit', LinkActionType::class, [
        'route' => 'category_edit',
        'route_params' => ['id', 'tab' => 'products'],
    ])
;
```

Set it to `true` to pass the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-batch-and-global-actions).

A closure returns the parameters. It gets the table's query parameters. In a row action, it gets the row data first:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder
    ->addRowAction('edit', LinkActionType::class, [
        'route' => 'category_edit',
        'route_params' => fn (Category $category, array $query) => [
            ...$query,
            'id' => $category->getId(),
        ],
    ])
;
```

### `target`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`, which renders no `target` attribute

Sets the value that will be used as an anchor [target attribute](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/a#attr-target).

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder
    ->addAction('wiki', LinkActionType::class, [
        'target' => '_blank',
    ])
;
```

When using the `LinkActionType` as a [row action](../../../docs/components/actions.md), you can provide a closure
that will receive the row data as an argument and should return a string.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder
    ->addRowAction('wiki', LinkActionType::class, [
        'target' => function (Configuration $configuration) {
            return $configuration->shouldOpenNewTab() ? '_blank' : '_self';
        },
    ])
;
```

## Inherited options

<ActionTypeOptions/>
