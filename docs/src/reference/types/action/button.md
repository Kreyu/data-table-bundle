<script setup>
    import ActionTypeOptions from "./options/action.md";
    import TurboPrefetchingSection from "./../../../shared/turbo-prefetching.md";
</script>

# ButtonActionType

[`ButtonActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/ButtonActionType.php) represents an action rendered as a link styled as a button.
Its parent is [`LinkActionType`](link.md).

## Prefetching

<TurboPrefetchingSection>

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;

$builder->addRowAction('show', ButtonActionType::class, [
    'attr' => [
        // note that this "false" should be string, not a boolean
        'data-turbo-prefetch' => 'false',
    ],
]);
```

</TurboPrefetchingSection>

## Options

This action type has no additional options.

## Inherited options

From [`LinkActionType`](link.md):

### `href`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`, which renders `href="#"` unless [`route`](#route) is set

Value of the action link's [href attribute](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/a#attr-href).

```php #
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;

$builder
    ->addAction('back', ButtonActionType::class, [
        'href' => $this->urlGenerator->generate('category_index'),
    ])
;
```

### `route`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`

Route name to generate the `href` from. Setting both `href` and `route` throws a `LogicException`.

### `route_params`

- **type**: `array`, `true` or `\Closure`
- **default**: `[]`

Parameters for the route set in [`route`](#route). In row actions, entries without a key are [names of row properties](../../../docs/components/actions.md#linking-to-a-route):

```php #
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;

$builder
    ->addRowAction('edit', ButtonActionType::class, [
        'route' => 'category_edit',
        'route_params' => ['id'],
    ])
;
```

Set it to `true` to pass the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-batch-and-global-actions).

A closure returns the parameters. It gets the table's query parameters. In a row action, it gets the row data first, e.g. `fn (Category $category) => ['slug' => $category->getUrlSlug()]`.

### `target`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`, which renders no `target` attribute

Sets the value that will be used as an anchor [target attribute](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/a#attr-target).

```php #
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;

$builder
    ->addAction('wiki', ButtonActionType::class, [
        'target' => '_blank',
    ])
;
```

From [`ActionType`](action.md):

<ActionTypeOptions/>
