<script setup>
    import ActionTypeOptions from "./options/action.md";
</script>

# ModalActionType

The [`ModalActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/ModalActionType.php) represents an action
that opens a modal dialog with contents loaded from given URL.

The trigger is a link (`<a href>`). Clicking it opens the modal and loads the URL into it via the `dialog` Stimulus controller.
As a batch action, the link's `href` gets the selected identifiers appended (`?id[]=1&id[]=2`).

What the URL should return depends on the theme:

| Theme | Modal | Response |
|-------|-------|----------|
| Base, Tailwind | native `<dialog>` | dialog body content |
| daisyUI | native `<dialog class="modal">` | `.modal-box` content |
| Bootstrap 5, Tabler | Bootstrap modal | `.modal-content` content: `.modal-header`, `.modal-body`, `.modal-footer` |

Bootstrap 5 and Tabler render the `.modal-dialog` and `.modal-content` themselves, with `modal-dialog-scrollable`. Put long content in `.modal-body`, so it scrolls inside the modal:

```twig
<div class="modal-header">
    <h5 class="modal-title">{{ product.name }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">…</div>
```

> [!WARNING]
> Requires the `dialog` controller in your `controllers.json`. It's enabled by default; if your file predates it, add it:
>
> ```json
> {
>   "controllers": {
>     "@kreyu/data-table-bundle": {
>       "dialog": {
>         "enabled": true,
>         "fetch": "eager"
>       }
>     }
>   }
> }
> ```
>
> `bootstrap-modal` is deprecated. Only themes that copied the old Bootstrap 5 `action_modal_control` block still use it.

## Options

Set either [`href`](#href) or [`route`](#route). Without either, the action throws a `LogicException`.

### `href`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`

URL to load the modal contents from. Can be used instead of [`route`](#route) and [`route_params`](#route-params) options,
so in most cases this would require to inject the URL generator service:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;

$builder
    ->addAction('help', ModalActionType::class, [
        'href' => $this->urlGenerator->generate('post_help_modal'),
    ])
;
```

When using the `ModalActionType` as a [row action](../../../docs/components/actions.md), you can provide a closure
that gets the row data and the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-row-action-links) and returns a URL.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;

$builder
    ->addRowAction('details', ModalActionType::class, [
        'href' => fn (Post $post) => $this->urlGenerator->generate('post_details_modal', [
            'id' => $post->getId(),
        ]),
    ])
;
```

> [!TIP]
> You can use [`route`](#route) and [`route_params`](#route-params) options instead of manually injecting the URL generator service.
> Setting both the `href` and `route` options throws a `LogicException`.

### `route`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`

Route name to generate the URL from. Can be used instead of [`href`](#href) option.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;

$builder
    ->addAction('help', ModalActionType::class, [
        'route' => 'post_help_modal',
    ])
;
```

When using the `ModalActionType` as a [row action](../../../docs/components/actions.md), you can provide a closure
that gets the row data and the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-row-action-links) and returns a route name.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;

$builder
    ->addRowAction('details', ModalActionType::class, [
        'route' => fn (Post $post) => $post->isPublished()
            ? 'post_published_details_modal'
            : 'post_draft_details_modal',
    ])
;
```

### `route_params`

- **type**: `array` or `\Closure` (if using as a row action)
- **default**: `[]`

Route parameters passed to the route set in the [`route`](#route) option. Can be used instead of [`href`](#href) option.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;

$builder
    ->addAction('help', ModalActionType::class, [
        'route' => 'post_help_modal',
        'route_params' => [
            'foo' => 'bar',
        ],
    ])
;
```

When using the `ModalActionType` as a [row action](../../../docs/components/actions.md), you can provide a closure
that gets the row data and the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-row-action-links) and returns a route params array.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;

$builder
    ->addRowAction('details', ModalActionType::class, [
        'route' => 'post_details_modal',
        'route_params' => fn (Post $post) => [
            'id' => $post->getId(),
        ],
    ])
;
```

### `size`

- **type**: `null` or `string`: `sm`, `lg`, `xl` or `full`
- **default**: `null`

Width of the modal. The modal never grows taller than the window; longer content scrolls inside it.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;

$builder
    ->addRowAction('details', ModalActionType::class, [
        'route' => 'product_details_modal',
        'route_params' => fn (Product $product) => ['id' => $product->getId()],
        'size' => 'xl',
    ])
;
```

Measured at a 1280 × 900 window:

| `size` | Bootstrap 5 | Tabler | daisyUI | Tailwind |
|--------|-------------|--------|---------|----------|
| `null` | `modal-dialog`, 500 px | 540 px | `modal-box`, 512 px | `max-w-lg`, 512 px |
| `sm` | `modal-sm`, 300 px | 380 px | `max-w-sm`, 384 px | `max-w-sm`, 384 px |
| `lg` | `modal-lg`, 800 px | 720 px | `max-w-3xl`, 768 px | `max-w-3xl`, 768 px |
| `xl` | `modal-xl`, 1140 px | 1140 px | `w-11/12 max-w-6xl`, 1152 px | `max-w-6xl`, 1152 px |
| `full` | `modal-fullscreen`, whole window | whole window | whole window, no rounded corners | window minus 1 rem on each side |

Each width is capped by the window. daisyUI and Tailwind keep 1 rem above and below the modal. Base ignores `size`: the browser sizes its `<dialog>` to the content and scrolls it when it's taller than the window.

## Inherited options

<ActionTypeOptions/>
