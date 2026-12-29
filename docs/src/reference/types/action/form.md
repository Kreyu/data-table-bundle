<script setup>
    import ActionTypeOptions from "./options/action.md";
</script>

# FormActionType

The [`FormActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/FormActionType.php) represents an action rendered as a submit button to a hidden form, which allows the action to use any HTTP method. 

## Options

### `action`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`, which renders `action="#"` unless [`route`](#route) is set

Sets the value that will be used as a form's `action` attribute.
Use [`route`](#route) and [`route_params`](#route-params) instead to skip injecting the URL generator.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder
    ->addAction('send', FormActionType::class, [
        'action' => $this->urlGenerator->generate('sms_send'),
    ])
;
```

As a row action, a closure gets the row data and the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-row-action-links) and returns the URL.

### `route`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`

Route name to generate the form's `action` from.

::: warning
Set either `action` or `route`. Setting both throws a `LogicException`.
:::

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder
    ->addAction('send', FormActionType::class, [
        'method' => 'POST',
        'route' => 'sms_send',
    ])
;
```

As a row action, a closure gets the row data and the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-row-action-links) and returns a route name.

### `route_params`

- **type**: `array`, `true` or `\Closure`
- **default**: `[]`

Parameters for the route set in [`route`](#route). In row actions, entries without a key are [names of row properties](../../../docs/components/actions.md#linking-to-a-route):

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder
    ->addRowAction('delete', FormActionType::class, [
        'method' => 'POST',
        'route' => 'post_delete',
        'route_params' => ['id'],
    ])
;
```

Set it to `true` to pass the [table's query parameters](../../../docs/components/actions.md#keeping-the-table-state-in-batch-and-global-actions).
With `GET`, the browser drops the query string of the form's `action`, so pass query parameters as path parameters or use `POST`.

A closure returns the parameters. It gets the table's query parameters. In a row action, it gets the row data first, e.g. `fn (Post $post) => ['slug' => $post->getUrlSlug()]`.

### `method`

- **type**: `string` or `\Closure` (if using as a row action)
- **default**: `'GET'`, or `'POST'` when [`csrf_token_id`](#csrf-token-id) is set

Sets the form's HTTP method. The value is uppercased.
Setting `GET` together with `csrf_token_id` throws, because the token would end up in the URL.
`GET` and `POST` go into the form's `method` attribute.
Any other method sends `POST` with a hidden `_method` field, which Symfony reads when `framework.http_method_override` is enabled.

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder
    ->addAction('send', FormActionType::class, [
        'method' => 'POST',
    ])
;
```

### `button_attr`

- **type**: `array` or `\Closure` (if using as a row action)
- **default**: `[]`

Attributes used to render the form submit button. The [`attr`](#attr) option sets the attributes of the `<form>`.

Classes are added to the ones from the theme. To change the button's color, use [`variant`](#variant).

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder
    ->addAction('remove', FormActionType::class, [
        'button_attr' => [
            'class' => 'px-3',
        ],
    ])
;
```

### `csrf_token_id`

- **type**: `null`, `string` or `\Closure` (if using as a row action)
- **default**: `null`

Adds a hidden `_token` field with a CSRF token for this id, and makes `method` default to `POST`.

::: warning
Don't set `method` to `GET` with a token. The form would send the token in the URL, so the action throws a `LogicException`.
:::

Stateless CSRF protection works too. The field has `data-controller="csrf-protection"`, so Symfony's `csrf_protection` Stimulus controller finds it.

Requires `symfony/security-csrf` and `framework.csrf_protection` enabled:

```bash
composer require symfony/security-csrf
```

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder
    ->addRowAction('delete', FormActionType::class, [
        'route' => 'post_delete',
        'route_params' => ['id'],
        'csrf_token_id' => 'delete',
    ])
;
```

Check the token in the controller (`#[IsCsrfTokenValid]` needs Symfony 7.1+):

```php
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/posts/{id}/delete', name: 'post_delete', methods: ['POST'])]
#[IsCsrfTokenValid('delete')]
public function delete(Post $post): Response
{
    // ...
}
```

Symfony 6.x → in an `AbstractController`, call `$this->isCsrfTokenValid('delete', $request->request->get('_token'))`.

As a row action, a closure gets the row data and returns the token id, e.g. `fn (Post $post) => 'delete'.$post->getId()`.

## Inherited options

<ActionTypeOptions/>
