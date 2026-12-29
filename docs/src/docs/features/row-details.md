# Row details

**Set `row_details` to give each row a details row** that stays hidden until the user opens it with a row action.

[[toc]]

## Rendering details from a template

The template renders with the table, once per row:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\RowDetailsActionType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->addRowAction('details', RowDetailsActionType::class);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('row_details', [
            'template_path' => 'product/_row_details.html.twig',
            'template_vars' => static fn (Product $product): array => ['product' => $product],
        ]);
    }
}
```

`templates/product/_row_details.html.twig`:

```twig
<p>{{ product.description }}</p>
```

`template_vars` also takes a plain array, the same for every row.

## Loading details on first open

**Set `url` instead of `template_path` to load the details only when the user opens them.** Setting both, or neither, fails.
The closure gets the row data and returns the URL:

```php
$resolver->setDefault('row_details', [
    'url' => fn (Product $product): string => $this->urlGenerator->generate('product_row_details', [
        'id' => $product->getId(),
    ]),
]);
```

The details row holds a lazy Turbo frame, the same mechanism as [deferred tables](asynchronicity.md).
It loads the URL the first time the row opens and keeps the content after that.
The theme's `action_modal_loading` block shows meanwhile, the same indicator as in modals.

**Wrap the response in a `<turbo-frame>` with the id Turbo sends in the `Turbo-Frame` header:**

```php
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestHeader;
use Symfony\Component\Routing\Attribute\Route;

class ProductRowDetailsController extends AbstractController
{
    #[Route('/products/{id}/row-details', name: 'product_row_details')]
    public function __invoke(Product $product, #[MapRequestHeader('Turbo-Frame')] string $turboFrame): Response
    {
        return $this->render('product/row_details.html.twig', [
            'product' => $product,
            'turboFrame' => $turboFrame,
        ]);
    }
}
```

`templates/product/row_details.html.twig`:

```twig
<turbo-frame id="{{ turboFrame }}">
    <p>{{ product.description }}</p>
</turbo-frame>
```

On Symfony 8.0 and older, read the id with `$request->headers->get('Turbo-Frame')`: `#[MapRequestHeader]` needs Symfony 8.1.

::: warning Without the matching `<turbo-frame>`, Turbo shows "Content missing" in the row.
:::

Links inside the details open as full page visits.

## Customizing the toggle

`RowDetailsActionType` is a [button action](../../reference/types/action/button.md), so the common action options work:
`label`, `icon`, `attr`, `variant`, `visible`, `disabled` and the rest. Only `confirmation` can't be set, and link options such as `href` have no effect.
It works only as a row action of a table with `row_details`; anywhere else it throws a `LogicException`.

```php
$builder->addRowAction('details', RowDetailsActionType::class, [
    'label' => 'Preview',
    'icon' => 'chevron-down',
    'variant' => 'secondary',
]);
```

The default label is "Details", translated in the `KreyuDataTable` domain.

The button gets `aria-expanded` and `aria-controls`, so screen readers announce whether the details are open.
Its test id is `kreyu-[identifier]`, e.g. `kreyu-products--row-action--details--3`.

::: tip The toggle needs the `row-details` Stimulus controller.
New installs get it enabled. If your `assets/controllers.json` lacks it, add it:

```json
"@kreyu/data-table-bundle": {
    "row-details": {
        "enabled": true,
        "fetch": "eager"
    }
}
```
:::

## How the details row renders

- It sits right under its row, with one cell spanning every visible column.
- Its id is `[table]--row-details--[row index]`, e.g. `products--row-details--3`, and its test id is `kreyu-` plus the id.
- It starts with the `hidden` attribute. The toggle removes and adds it.
- Exports and the [profiler](profiler.md) skip details rows.

Override `table_body_row_details` to change the row, or pass `table_body_row_details_attr` to set attributes of its cell:

```twig
{{ data_table(products, { table_body_row_details_attr: { class: 'bg-light' } }) }}
```

| Variable                          | Meaning                                                    |
|-----------------------------------|------------------------------------------------------------|
| `value_row.vars.row_details.id`   | Id of the details `<tr>`; the toggle's `aria-controls`     |
| `value_row.vars.row_details.url`  | URL from `url`; `null` with `template_path`                |
| `value_row.vars.row_details.template_path` | Template from `template_path`; `null` with `url`  |
| `value_row.vars.row_details.template_vars` | Variables for the template                        |
| `column_count`                    | Visible columns, for `colspan`                             |

::: warning Overriding `table_body_row_results`? Render the details rows too.
After each value row:

```twig
{% if value_row.vars.row_details %}
    {{ block('table_body_row_details') }}
{% endif %}
```
:::

::: warning Details rows are `<tr>` elements in the table body.
CSS that stripes rows with `:nth-child` counts them too.
:::

See [Theming](theming.md) for where to put block overrides.
