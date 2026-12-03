<script setup>
    import ActionTypeOptions from "./options/action.md";
    import TurboPrefetchingSection from "./../../../shared/turbo-prefetching.md";
</script>

# ButtonActionType

The [`ButtonActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/ButtonActionType.php) represents an action rendered as a link styled as a button.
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

- **type**: `string` or `\Closure` (if using as a row action)
- **default**: `'#'`

A value used as an action link [href attribute](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/a#attr-href).

```php #
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;

$builder
    ->addAction('back', ButtonActionType::class, [
        'href' => $this->urlGenerator->generate('category_index'),
    ])
;
```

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
