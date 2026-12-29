<script setup>
    import ActionTypeOptions from "./options/action.md";
    import TurboPrefetchingSection from "./../../../shared/turbo-prefetching.md";
</script>

# LinkDropdownItemActionType

The [`LinkDropdownItemActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/Dropdown/LinkDropdownItemActionType.php) 
represents an action rendered as dropdown item with a simple link.  It is meant to be used as a child of the [`DropdownActionType`](dropdown.md).
Its parent is [`LinkActionType`](link.md).

## Prefetching

<TurboPrefetchingSection>

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;

$builder
    ->addRowAction('advanced', DropdownActionType::class, [
        'actions' => [
            $builder->createAction('show', LinkDropdownItemActionType::class, [
                'attr' => [
                    // note that this "false" should be string, not a boolean
                    'data-turbo-prefetch' => 'false',
                ],
            ]),
        ],
    ])
;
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

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;

$builder
    ->addAction('advanced', DropdownActionType::class, [
        'actions' => [
            $builder->createAction('update', LinkDropdownItemActionType::class, [
                'href' => '#',           
            ]),
        ],
    ])
;
```

When using `LinkDropdownItemActionType` as a [row action](../../../docs/components/actions.md), you can provide a closure
that gets the row data and the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-row-action-links) and returns a string.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;

$builder
    ->addRowAction('advanced', DropdownActionType::class, [
        'actions' => [
            $builder->createRowAction('update', LinkDropdownItemActionType::class, [
                'href' => function (Post $post, array $query) {
                    return $this->urlGenerator->generate('post_update', [
                        ...$query,
                        'id' => $post->getId(),
                    ]);
                },
            ]),
        ],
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

As a row action, a closure gets the row data and the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-row-action-links) and returns a route name.

### `route_params`

- **type**: `array`, `true` or `\Closure`
- **default**: `[]`

Parameters for the route set in [`route`](#route). In row actions, entries without a key are [names of row properties](../../../docs/components/actions.md#linking-to-a-route):

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;

$builder
    ->addRowAction('advanced', DropdownActionType::class, [
        'actions' => [
            $builder->createRowAction('update', LinkDropdownItemActionType::class, [
                'route' => 'post_update',
                'route_params' => ['id'],
            ]),
        ],
    ])
;
```

Set it to `true` to pass the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-batch-and-global-actions).

A closure returns the parameters. It gets the table's query parameters. In a row action, it gets the row data first, e.g. `fn (Post $post) => ['slug' => $post->getUrlSlug()]`.

### `target`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`, which renders no `target` attribute

Sets the value that will be used as an anchor [target attribute](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/a#attr-target).

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;

$builder
    ->addAction('preview', DropdownActionType::class, [
        'actions' => [
            $builder->createAction('render', LinkDropdownItemActionType::class, [
                'href' => '#',
                'target' => '_blank',
            ]),
        ],
    ])
;
```

When using `LinkDropdownItemActionType` as a [row action](../../../docs/components/actions.md), you can provide a closure
that gets the row data and returns a string.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;

$builder
    ->addRowAction('advanced', DropdownActionType::class, [
        'actions' => [
            $builder->createRowAction('wiki', LinkDropdownItemActionType::class, [
                'target' => function (Configuration $configuration) {
                    return $configuration->isExternal() ? '_blank' : '_self';
                },
            ])
        ],
    ])
    
;
```

From [`ActionType`](action.md):

<ActionTypeOptions/>
