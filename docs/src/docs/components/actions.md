<script setup>
    import TurboPrefetchingSection from "./../../shared/turbo-prefetching.md";
</script>

# Actions

[[toc]]

## Prerequisites

There are three contexts that the action can be defined with:

**Regular actions**

Regular actions are not bound to any data, and are displayed on top of the data table.
This kind of action can be used, for example, for "Create" button that redirects to a form.

**Row actions**

Actions that are bound to a row, displayed in an "actions" column.
This kind of action can be used, for example, for "Update" button that redirects to edit form for a record.

**Batch actions**

Actions that are bound to a multiple rows, selected by a checkbox column. 
Batch actions require `batch` Stimulus controller enabled: 

```json5
// assets/controllers.json
{
    "controllers": {
        "@kreyu/data-table-bundle": {
            // ...
            "batch": {
                "enabled": true
            }
        }
    }
}
```

## Adding actions

Actions can be added by using a data table builder's `addAction()`, `addRowAction()` and `addBatchAction()` methods:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addAction('create', ButtonActionType::class, [
                'href' => $this->urlGenerator->generate('app_product_create'),
            ])
            // note that row action has access to a row data in a callable
            ->addRowAction('update', ButtonActionType::class, [
                'href' => function (Product $product) {
                    return $this->urlGenerator->generate('app_product_update', [
                        'id' => $product->getId(),                
                    ]);
                }
            ])
            ->addBatchAction('delete', ButtonActionType::class, [
                'href' => $this->urlGenerator->generate('app_product_batch_delete'),
            ])
        ;
    }
}
```

Those methods accept _three_ arguments:

- action name;
- action type — with a fully qualified class name; leave it out for `ButtonActionType`;
- action options — defined by the action type, used to configure the action;

For reference, see [available action types](../../reference/types/action.md).

### Linking to a route

Link, button, form and modal actions take `route` and `route_params`, so you don't need the URL generator:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder->addRowAction('edit', LinkActionType::class, [
    'route' => 'app_product_edit',
    // passes the "id" of the product and a fixed "tab"
    'route_params' => ['id', 'tab' => 'stock'],
]);
```

In row actions, entries without a key are names of row properties. They work with objects and arrays.
Entries with a key are passed as they are.

If the parameter and the property have different names, use a closure:

```php
'route_params' => fn (Product $product) => ['slug' => $product->getUrlSlug()],
```

### Keeping the table state in row action links

Row action closures get the row data first and the table's query parameters second: filters, sorting, page, items per page and the column visibility group.
Add them to the URL to bring the user back to the same table state:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder->addRowAction('edit', LinkActionType::class, [
    'href' => fn (Product $product, array $query) => $this->urlGenerator->generate('app_product_edit', [
        ...$query,
        'id' => $product->getId(),
    ]),
]);
```

The edit page gets the parameters in its URL. See [Going back to the table](#going-back-to-the-table).

Closures can also take only the row data. Leave the second parameter without a default value, or the closure doesn't get the table's parameters.

With a [`route`](#linking-to-a-route), add them in `route_params`:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

$builder->addRowAction('edit', LinkActionType::class, [
    'route' => 'app_product_edit',
    'route_params' => fn (Product $product, array $query) => [...$query, 'id' => $product->getId()],
]);
```

### Keeping the table state in batch and global actions

Set `route_params` to `true` to pass the table's query parameters:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder->addBatchAction('archive', FormActionType::class, [
    'method' => 'POST',
    'route' => 'app_product_batch_archive',
    'route_params' => true,
]);
```

To add your own parameters, use a closure. It gets the table's query parameters:

```php
'route_params' => fn (array $query) => [...$query, 'reason' => 'discontinued'],
```

### Going back to the table

Use `DataTableUrlGeneratorInterface` to redirect back to the same filters, sorting and page:

```php
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\Request\DataTableUrlGeneratorInterface;

#[Route('/products/archive', name: 'app_product_batch_archive', methods: ['POST'])]
public function batchArchive(Request $request, DataTableUrlGeneratorInterface $dataTableUrlGenerator): Response
{
    $productIds = $request->request->all('id');

    // ...

    return $this->redirect($dataTableUrlGenerator->generate(ProductDataTableType::class, 'app_product_index'));
}
```

The URL contains only the table's own parameters from the current request. Other query parameters, such as `reason` above, are left out.
Pass the route parameters and query parameters you want to add as the third argument. They win over the table's:

```php
$dataTableUrlGenerator->generate(ProductDataTableType::class, 'app_product_index', ['tab' => 'archived']);
```

If the type has required options, or the table was created with `createNamedDataTable()`, pass the data table instead of the type:

```php
$dataTable = $this->createNamedDataTable('products_'.$warehouse->getId(), ProductDataTableType::class, $queryBuilder);
$dataTable->handleRequest($request);

$dataTableUrl = $dataTableUrlGenerator->generate($dataTable, 'app_product_index');
```

To open the table with filters you choose, use [`generateFiltered()`](../usage.md#linking-to-a-data-table).

To keep every query parameter of the request, yours included, use Symfony's `redirectToRoute()`:

```php
return $this->redirectToRoute('app_product_index', $request->query->all());
```

## Creating action types

If built-in action types are not enough, you can create your own. In the following sections, you'll create an action that opens a [Bootstrap offcanvas](https://getbootstrap.com/docs/5.3/components/offcanvas/) panel.

Action types are classes that implement [ActionTypeInterface](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/ActionTypeInterface.php), although, it is recommended to extend from the [AbstractActionType](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/AbstractActionType.php) class:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\AbstractActionType;

class OffcanvasActionType extends AbstractActionType
{
}
```

<div class="tip custom-block" style="padding-top: 8px;">

Recommended namespace for the action type classes is `App\DataTable\Action\Type\`.

</div>

### Action type inheritance

Because our offcanvas action fundamentally renders as a button, let's base it off the built-in [`ButtonActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/ButtonActionType.php).
Provide the fully-qualified class name of the parent type in the `getParent()` method:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\AbstractActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;

class OffcanvasActionType extends AbstractActionType
{
    public function getParent(): ?string
    {
        return ButtonActionType::class;
    }
}
```

::: tip
If you take a look at the [`AbstractActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/AbstractActionType.php), 
you'll see that `getParent()` method returns fully-qualified name of the [`ActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/ActionType.php) type class.
This is the type that defines all the basic options, such as `attr`, `label`, etc.
:::

### Rendering the action type

Because our offcanvas action is based off the built-in [`ButtonActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/ButtonActionType.php),
it will be rendered as a button without any additional configuration. However, in our case, we want to add the offcanvas panel itself.

First, create a custom data table theme with an `action_offcanvas_control` block:

```twig
{# templates/data_table/theme/_offcanvas.html.twig #}

{% block action_offcanvas_control %}
    <button type="button" class="btn btn-primary" data-bs-toggle="offcanvas" data-bs-target="#{{ identifier }}--offcanvas">
        {{ label }}
    </button>

    <div class="offcanvas offcanvas-end" tabindex="-1" id="{{ identifier }}--offcanvas">
        <div class="offcanvas-body">
        </div>
    </div>
{% endblock %}
```

`identifier` is unique for each row, so every row action gets its own panel.

The block naming follows a set of rules:

- for actions, it always starts with `action_` prefix;
- next comes the block prefix of the action type;
- it always ends with the `_control` suffix;

If you take a look at the [`AbstractActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/AbstractActionType.php),
you'll see that `getBlockPrefix()` returns snake cased short name of the type class, without the `ActionType` suffix.

Because our type class is named `OffcanvasActionType`, its default block prefix is `offcanvas`.

::: warning
Pick a block prefix that no built-in type uses. If you name your type `ModalActionType`, it gets the prefix `modal`, so its `action_modal_control` block replaces the built-in [`ModalActionType`](../../reference/types/action/modal.md) block in every data table that uses your theme.
:::

Now, the custom theme should be added to the bundle configuration:

::: code-group

```yaml [YAML]
kreyu_data_table:
  defaults:
    themes:
      # ...
      - 'data_table/theme/_offcanvas.html.twig'
```

```php [PHP]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'themes' => [
                // ...
                'data_table/theme/_offcanvas.html.twig',
            ],
        ],
    ]);
};
```

:::

If no configured theme defines the `action_offcanvas_control` block, the bundle renders the parent type's block.
Here the parent is [`ButtonActionType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Type/ButtonActionType.php), so the action renders the `action_button_control` block: a plain button without the panel. `base` has no `action_button_control`, so there it renders `action_link_control`, the block of the button's own parent type.

### Adding configuration options

Action type options allow to configure the behavior of the action types.
The options are defined in the `configureOptions()` method, using the [OptionsResolver component](https://symfony.com/doc/current/components/options_resolver.html).

Imagine you want to provide a template to render as the offcanvas panel's contents.
The template could be provided by a custom `template_path` and `template_vars` options:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\AbstractActionType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OffcanvasActionType extends AbstractActionType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            // define options required by the type
            ->setRequired('template_path')
            // define available options and their default values
            ->setDefaults([
                'template_vars' => [],
            ])
            // optionally you can restrict type of the options
            ->setAllowedTypes('template_path', 'string')
            ->setAllowedTypes('template_vars', 'array')
        ;
    }
}
```

Now you can configure the new option when using the action type:

```php
class UserDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            // ...
            ->addRowAction('details', OffcanvasActionType::class, [
                'template_path' => 'user/details.html.twig',
            ])
        ;
    }
}
```

### Passing variables to the template

Now, the `template_path` and `template_vars` options are defined, but are not utilized by the system in any way.
In our case, we'll pass the options to the view, and use them to render the template itself:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\AbstractActionType;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;

class OffcanvasActionType extends AbstractActionType
{
    public function buildView(ActionView $view, ActionInterface $action, array $options): void
    {
        $view->vars['template_path'] = $options['template_path'];
        $view->vars['template_vars'] = $options['template_vars'];
    }
}
```

Now we can update the template of the type class to use the newly added variables:

```twig
{# templates/data_table/theme/_offcanvas.html.twig #}

{% block action_offcanvas_control %}
    <button type="button" class="btn btn-primary" data-bs-toggle="offcanvas" data-bs-target="#{{ identifier }}--offcanvas">
        {{ label }}
    </button>

    <div class="offcanvas offcanvas-end" tabindex="-1" id="{{ identifier }}--offcanvas">
        <div class="offcanvas-body">
            {{ include(template_path, template_vars) }} // [!code ++]
        </div>
    </div>
{% endblock %}
```

### Using row data in options

> What if I want to pass an option based on the row data?

If the action type is used for a row action, the `ActionView` parent will be an instance of `ColumnValueView`,
which can be used to retrieve a data of the row. This can be used in combination with accepting the `callable` options:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\AbstractActionType;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView; // [!code ++] 
use Symfony\Component\OptionsResolver\OptionsResolver;

class OffcanvasActionType extends AbstractActionType
{
    public function buildView(ActionView $view, ActionInterface $action, array $options): void
    {
        if ($view->parent instanceof ColumnValueView) { // [!code ++] 
            $value = $view->parent->vars['value']; // [!code ++] 

            foreach (['template_path', 'template_vars'] as $optionName) { // [!code ++] 
                if ($options[$optionName] instanceof \Closure) { // [!code ++] 
                    $options[$optionName] = $options[$optionName]($value); // [!code ++] 
                } // [!code ++]
            } // [!code ++]
        } // [!code ++]
    
        $view->vars['template_path'] = $options['template_path'];
        $view->vars['template_vars'] = $options['template_vars'];
    }
    
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            // define options required by the type
            ->setRequired('template_path')
            // define available options and their default values
            ->setDefaults([
                'template_vars' => [],
            ])
            // optionally you can restrict type of the options
            ->setAllowedTypes('template_path', 'string') // [!code --]
            ->setAllowedTypes('template_path', ['string', \Closure::class]) // [!code ++]
            ->setAllowedTypes('template_vars', 'array') // [!code --]
            ->setAllowedTypes('template_vars', ['array', \Closure::class]) // [!code ++]
        ;
    }
}
```

Now, you can use the `callable` options when defining the offcanvas row action:

```php
class UserDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            // ...
            ->addRowAction('details', OffcanvasActionType::class, [
                'template_path' => 'user/details.html.twig',
                'template_vars' => function (User $user) { // [!code ++]
                    return [ // [!code ++]
                        'user_id' => $user->getId(), // [!code ++]
                    ]; // [!code ++]
                }, // [!code ++]
            ])
        ;
    }
}
```

## Action type extensions

Action type extensions allows modifying configuration of the existing action types, even the built-in ones.
Let's assume, that we want to add a [Bootstrap tooltip](https://getbootstrap.com/docs/5.3/components/tooltips/#overview) for every button action, as long as their `title` attribute is defined.

Action type extensions are classes that implement [`ActionTypeExtensionInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Extension/ActionTypeExtensionInterface.php).
However, it's better to extend from the [`AbstractActionTypeExtension`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Action/Extension/AbstractActionTypeExtension.php):

```php
use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Action\Extension\AbstractActionTypeExtension;
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TooltipActionTypeExtension extends AbstractActionTypeExtension
{
    public function buildView(ActionView $view, ActionInterface $action, array $options): void
    {
        if (!$options['tooltip']) {
            return;
        }
        
        $title = $view->vars['attr']['title'] ?? null;
        
        if (empty($title)) {
            return;
        }
        
        $view->vars['attr']['data-bs-toggle'] = 'tooltip';
        $view->vars['attr']['data-bs-placement'] = 'top';
        $view->vars['attr']['data-bs-title'] = $title;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('tooltip', true)
            ->setAllowedTypes('tooltip', 'bool')
        ;
    }
    
    public static function getExtendedTypes(): iterable
    {
        return [ButtonActionType::class];
    }
}
```

Now, as long as the button action `tooltip` option equals to `true` (by default), and a `title` attribute is set,
the action will be rendered with Bootstrap tooltip attributes. You can even use the action name instead of the `title` attribute!

## Icon-only actions

Set `icon_only` to show only the icon. The label becomes the button's `title` and stays readable for screen readers:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;

$builder->addRowAction('edit', ButtonActionType::class, [
    'label' => 'Edit',
    'icon' => 'pencil',
    'icon_only' => true,
]);
```

To make every action icon-only, set the default in an [action type extension](#action-type-extensions) for `ActionType`:

```php
use Kreyu\Bundle\DataTableBundle\Action\Extension\AbstractActionTypeExtension;
use Kreyu\Bundle\DataTableBundle\Action\Type\ActionType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class IconOnlyActionTypeExtension extends AbstractActionTypeExtension
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('icon_only', true);
    }

    public static function getExtendedTypes(): iterable
    {
        return [ActionType::class];
    }
}
```

Actions without an `icon` keep showing their label.

## Adding action confirmation

Actions can be configured to require confirmation (by the user) before being executed.
[Batch actions](#batch-action-specifics) ask by default, and their dialog shows how many rows are selected.

![Action confirmation modal with the Tabler theme](/action_confirmation_modal.png)

To enable action confirmation, set its `confirmation` option to `true`. To turn it off for a batch action, set it to `false`:

```php
$builder->addRowAction('remove', ButtonActionType::class, [
    'confirmation' => true,
]);
```

**Works in every theme.** Base, Tailwind and daisyUI open a native `<dialog>` through the `dialog` Stimulus controller ([enable it](../installation.md#enable-the-stimulus-controllers)). Bootstrap 5 and Tabler use their own Bootstrap modal.

The action itself renders as a `<button>` without a URL. Only the confirm link has the URL, and Turbo doesn't prefetch it, so the URL is requested only after the user confirms.

The button keeps `class`, `id`, `style`, `title`, `data-testid` and the `aria-*` attributes from `attr` (`button_attr` for form actions). All other attributes, such as `data-action`, `data-turbo-frame` or `download`, go to the confirm control, so your scripts also run after the user confirms.

Modal, dropdown and row details actions don't support `confirmation`. For a dropdown, set it on the dropdown's items.

To configure the confirmation modal, pass the array as the `confirmation` option. These are the defaults:

```php
$builder->addRowAction('remove', ButtonActionType::class, [
    'confirmation' => [
        'translation_domain' => 'KreyuDataTable',
        'label_title' => 'Action confirmation',
        'label_description' => 'Are you sure you want to execute this action?',
        'label_confirm' => 'Confirm',
        'label_cancel' => 'Cancel',
        'type' => 'danger', // "danger", "warning" or "info"
    ],
]);
```

For details, see the [`confirmation`](../../reference/types/action/action.md#confirmation) option.

Form actions send a CSRF token, and default to `POST`, once you set [`csrf_token_id`](../../reference/types/action/form.md#csrf-token-id).

The button that opens the confirmation has `data-testid="kreyu-[identifier]--confirmation-trigger"`, e.g. `kreyu-products--row-action--delete--3--confirmation-trigger`. The number is the row's position on the page, starting at 0. Use it in browser tests.

## Disabling an action

**Show an action the user can't run yet, with the reason as a tooltip:**

```php
$builder->addRowAction('delete', FormActionType::class, [
    'action' => fn (Product $product) => $this->urlGenerator->generate('product_delete', ['id' => $product->getId()]),
    'csrf_token_id' => fn (Product $product) => 'delete-product-'.$product->getId(),
    'confirmation' => true,
    'disabled' => fn (Product $product) => $product->hasOrders(),
    'disabled_reason' => 'The product has orders.',
]);
```

A disabled action renders a disabled button in the action's style. It has no link, form, dialog or confirmation, so clicking it does nothing. With a `disabled_reason`, keyboard users can still focus it and read the reason. Every action type supports it.

See [`disabled`](../../reference/types/action/action.md#disabled) and [`disabled_reason`](../../reference/types/action/action.md#disabled-reason).

## Conditionally rendering the action

Configure action visibility with its [`visible`](../../reference/types/action/action.md#visible) option:

```php
$builder->addRowAction('remove', ButtonActionType::class, [
    'visible' => $this->security->isGranted('ROLE_ADMIN'),
]);
```

In a row action, `visible` also takes a closure. The other closures of the action run only for the rows it returns `true` for, so they don't have to check the same condition again:

```php
$builder->addRowAction('invoice', ButtonActionType::class, [
    'visible' => fn (Order $order) => $order->getInvoice() !== null,
    'route' => 'invoice_show',
    'route_params' => fn (Order $order) => ['id' => $order->getInvoice()->getId()],
]);
```

Another approach would be simply not adding the action at all:

```php
if ($this->security->isGranted('ROLE_ADMIN')) {
    $builder->addRowAction('remove', ButtonActionType::class);
}
```

What differentiates those two methods, is that by using the `visible` option, the action is still defined in the data table, but is not rendered in the view.
It may be useful in some cases, for example, when the actions can be modified outside the data table builder.

## Configuring the actions column

The bundle adds a column named `__actions` for your row actions. The `DataTableBuilderInterface::ACTIONS_COLUMN_NAME` constant holds this name.

To change its label or position, add the column yourself after the row actions. The bundle then doesn't add its own:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\ActionsColumnType;

$builder->addColumn('__actions', ActionsColumnType::class, [
    'actions' => $builder->getRowActions(),
    'label' => 'Options',
    'priority' => 10, // renders before columns with a lower priority
]);
```

To leave the column out, call `$builder->setAutoAddingActionsColumn(false)`.

## Batch action specifics

### Adding checkbox column

Batch actions require the user to select specific rows. This is handled by the [`CheckboxColumnType`](../../reference/types/column/checkbox.md),
which simply renders a checkbox with value set to row identifier. To help with that process,
if at least one batch action is defined, this checkbox column will be added automatically.

This column will be named `__batch`, which can be referenced using the `DataTableBuilderInterface::BATCH_CHECKBOX_COLUMN_NAME` constant.

The column is added when the data table is built, after `buildDataTable()`, so calling `$builder->getColumn('__batch')` there throws an exception.
To configure it, add a `__batch` column yourself, as in the sections below. The bundle then doesn't add its own.
The automatic column has `priority` set to 1000, so it renders first. Add yours as the first column, or give it a priority too.

This behavior can be disabled (or enabled back again) using the builder's method:

```php
$builder->setAutoAddingBatchCheckboxColumn(false);
```

### Selecting rows across pages

Selected rows stay selected when the user changes the page, sorts or filters. The bar above the table shows how many rows are selected, how many of them aren't on the current page, and a **Clear selection** button.
Once every row on the page is selected, the bar also offers **Select all rows**, which selects every row that matches the current filters.
The button is missing if all rows fit on one page, if the page wasn't loaded with `GET`, or if an `ArrayProxyQuery` [holds only the current page](../usage.md#using-array-as-data-source).

Your controller needs no change. It gets the identifiers of all selected rows:

```php
#[Route('/products/delete', name: 'app_product_batch_delete', methods: ['POST'])]
public function batchDelete(Request $request): Response
{
    $productIds = $request->request->all('id');

    // ...
}
```

The browser tab remembers the selection until the action is sent or the user clears it. Every user, page and data table has its own selection.

With Doctrine ORM, the query you pass to the table separates selections too. If it starts with `product.warehouse = 5`, its rows never mix with those of warehouse 6. It doesn't matter if the value comes from the URL, the session or a Doctrine SQL filter. Conditions added in `PRE_INITIALIZE` and `PRE_FILTER` listeners count too.
The table's own filters, sorting and paging don't count.

::: warning Other data sources
Arrays and custom proxy queries can't tell their rows apart. Put the value in the table name, e.g. `createNamedDataTable('products_'.$warehouseId, ...)`. Custom proxy queries can also [implement an interface](../features/data-sources.md#selection-scope).
:::

::: tip Values that change on every request
Dates in the query count by day, so `product.publishedAt <= :now` keeps the selection. Another value that changes on every request, such as `time()`, ends the selection with the page.

If one page shows different hours of the same day, put the hours in the table name.
:::

The selection can contain rows that no longer exist (e.g. a row deleted with its row action), so skip identifiers your controller doesn't find.
If your own script runs the action, clear the selection when it's done:

```js
dataTable.querySelector('[data-kreyu--data-table-bundle--batch-target="clearSelection"]').click();
```

If you want the selection to end with the page, turn it off:

```php
use Symfony\Component\OptionsResolver\OptionsResolver;

public function configureOptions(OptionsResolver $resolver): void
{
    $resolver->setDefault('batch_remember_selection', false);
}
```

This also removes **Select all rows**. To change the default for all data tables, use the [`defaults.batch.remember_selection`](../../reference/configuration.md#data-table-builder-defaults) configuration.

**Two limits apply to long selections:**

- Users can select up to PHP's `max_input_vars` minus 50 rows, so 950 by default. PHP drops the form fields above `max_input_vars`. If more rows match the filters, the bar shows this limit instead of **Select all rows**. To allow more rows, raise `max_input_vars` in `php.ini`.
- Links, modals and `GET` forms carry the identifiers in the URL. Links with `data-turbo-method="post"` don't. The table stops an action whose URL is longer than 8,000 bytes and asks the user to select fewer rows.

If users select hundreds of rows, use a `FormActionType` with the `POST` method, which has no URL limit:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder->addBatchAction('delete', FormActionType::class, [
    'route' => 'app_product_batch_delete',
    'csrf_token_id' => 'delete-products',
]);
```

::: warning
Selected identifiers come from the browser. Check in your controller that the user is allowed to change each row.
:::

::: tip
The selection ends with the page in tables with [several checkbox columns](#multiple-checkbox-columns), in browsers that block `sessionStorage`, and in themes that don't render the [`batch_action_bar_selection`](../../reference/twig.md#action-bar-blocks) block.
:::

### Changing identifier parameter name

By default, the checkbox column type will add the `id` parameter to the batch actions.
For example, checking rows with ID 1, 2 will result in:

- every batch action's `href` attribute gets `id[]=1&id[]=2` in its query string
- every batch action's `data-id` attribute is set to `["1","2"]`, a JSON array of strings

The parameter name can be changed by providing the `identifier_name` option:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\CheckboxColumnType;

$builder->addColumn('__batch', CheckboxColumnType::class, [
    'identifier_name' => 'product_id',
]);
```

Using the above configuration, checking rows with ID 1, 2 will result in:

- every batch action's `href` attribute gets `product_id[]=1&product_id[]=2` in its query string
- every batch action's `data-product-id` attribute is set to `["1","2"]`

Data attribute names turn underscores in the identifier name into hyphens.

Actions without an `href` attribute, such as form actions, get no query parameters and no `href`.
The bundle doesn't read the data attributes. Use them in your own scripts.

If `FormActionType` is used, the scripts will append hidden inputs with selected values, for example:

```html
<input type="hidden" name="id[]" value="1">
<input type="hidden" name="id[]" value="2">
```

### Changing identifier parameter value

By default, the checkbox column type will try to retrieve the identifier on the `id` property path.
This can be changed similarly to other column types, by providing the `property_path` option:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\CheckboxColumnType;

$builder->addColumn('__batch', CheckboxColumnType::class, [
    'property_path' => 'uuid',
]);
```

If property accessor is not enough, use the `getter` option:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\CheckboxColumnType;

$builder->addColumn('__batch', CheckboxColumnType::class, [
    'getter' => fn (Product $product) => $product->getUuid(),
]);
```

If database ids must not reach the browser, return an encoded value from `getter`. The controller that handles the action then decodes it:

```php
$builder->addColumn('__batch', CheckboxColumnType::class, [
    'getter' => fn (Product $product) => $this->productIdEncoder->encode($product->getId()),
]);
```

### Multiple checkbox columns

Using multiple checkbox columns for a single data table is supported.
Turn off the automatic `__batch` column, or it gets added as a third one.
For example, using the following configuration:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Column\Type\CheckboxColumnType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->setAutoAddingBatchCheckboxColumn(false)
            ->addColumn('productId', CheckboxColumnType::class, [
                'property_path' => 'id',
                'identifier_name' => 'product_id',
            ])
            ->addColumn('categoryId', CheckboxColumnType::class, [
                'property_path' => 'category.id',
                'identifier_name' => 'category_id',
            ])
        ;
    }
}
```

And having a data set which consists of two rows:

| Product ID | Category ID |
|------------|-------------|
| 1          | 3           |
| 2          | 4           |

Checking the first row's product and second row's category will result in:

- every batch action's `href` attribute gets `product_id[]=1&category_id[]=4` in its query string
- every batch action's `data-product-id` attribute is set to `["1"]` and `data-category-id` to `["4"]`

Actions without an `href` attribute, such as form actions, get no query parameters and no `href`.
The bundle doesn't read the data attributes. Use them in your own scripts.

If `FormActionType` is used, the scripts will append hidden inputs with selected values, for example:

```html
<input type="hidden" name="product_id[]" value="1">
<input type="hidden" name="category_id[]" value="4">
```

## Dropdown actions

In some cases, it may be useful to group multiple actions under a single dropdown.

To do so, define an action using the [`DropdownActionType`](../../reference/types/action/dropdown.md) type:
Then, define child actions under its `actions` array. Each child action can be created using the builder's `createAction`, `createRowAction` or `createBatchAction` method, depending on the context:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;

$builder
    ->addRowAction('advanced', DropdownActionType::class, [
        'actions' => [
            $builder->createRowAction('update', LinkDropdownItemActionType::class, [
                'href' => function (Post $post) {
                    return $this->urlGenerator->generate('post_update', [
                        'id' => $post->getId(),
                    ]);
                },
            ]),
        ],
    ])
;
```

To create the items on demand, pass a callable instead of an array. See the [`actions` option](../../reference/types/action/dropdown.md#actions).

> [!TIP]
> Although any action type can be used, rendering forms and buttons inside a dropdown may look weird.
> Therefore, it is recommended to use [`LinkDropdownItemActionType`](../../reference/types/action/link-dropdown-item.md) for dropdown items,
> so it will be rendered properly as a simple link.

## Modal actions

You can define an action to open a modal with contents loaded from given URL.
For example, let's define a modal that displays a post details.

**Base, Tailwind and daisyUI open a native `<dialog>`; Bootstrap 5 and Tabler open a Bootstrap modal.** Both need the `dialog` Stimulus controller — [enable it](../installation.md#enable-the-stimulus-controllers).

Add a row action with `ModalActionType`:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;

$builder
    ->addRowAction('details', ModalActionType::class, [
        'route' => 'post_details_modal',
        'route_params' => ['id'],
        // You can generate the URL by yourself with "href" option
        // instead of using "route" and "route_params":
        //
        // 'href' => function (Post $post) {
        //     return $this->urlGenerator->generate('post_details_modal', [
        //         'id' => $post->getId(),
        //     ]);
        // },
    ])
;
```

Now, make sure the `post_details_modal` route is defined in a controller:

```php
#[Route('/posts/{id}/details', name: 'post_details_modal')]
public function details(Post $post): Response
{
    return $this->render('posts/details_modal.html.twig', [
        'post' => $post,
    ]);
}
```

The response replaces the modal contents as is. What to render depends on the theme.

**Base, Tailwind, daisyUI** → only the body content:

```twig
{# templates/posts/details_modal.html.twig #}
<h5>{{ post.title }}</h5>
<p>{{ post.content }}</p>
```

**Bootstrap 5, Tabler** → what goes in `.modal-content`. Put long content in `.modal-body`, so it scrolls inside the modal:

```twig
{# templates/posts/details_modal.html.twig #}
<div class="modal-header">
    <h5 class="modal-title">{{ post.title }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <p>{{ post.content }}</p>
</div>
```

**Set `size` for a wider modal:** `sm`, `lg`, `xl` or `full`. Every theme except base maps it to its own modal widths:

```php
$builder->addRowAction('details', ModalActionType::class, [
    'route' => 'post_details_modal',
    'route_params' => ['id'],
    'size' => 'xl',
]);
```

For more details, see the [`ModalActionType`](../../reference/types/action/modal.md) reference page.

## Action variants

Actions can define theme-specific variants to change how they are rendered.

For example, if you have a `delete` action, you may call it being **destructive**:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder->addRowAction('delete', FormActionType::class, [
    'method' => 'DELETE',
    'variant' => 'destructive', // btn btn-danger [...]
]);
```

In Bootstrap 5 and Tabler, the action gets the `btn-danger` class.

There are no limitations on the variant name, you can use any string you like, as long as the theme can support it.

You can still use `attr` to add custom attributes to the action. Form actions take the button's attributes in `button_attr`, because their `attr` goes to the `<form>`. Classes will get concatenated:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder->addRowAction('delete', FormActionType::class, [
    'method' => 'DELETE',
    'variant' => 'destructive',
    'button_attr' => [
        'class' => 'px-3', // btn [...] btn-danger px-3
    ],
]);
```

If you're defining a row action, you can set the variant based on the row data via a closure.
For example, look at a `toggle` action that changes its icon and variant based on the post's active state:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;

$builder->addRowAction('toggle', FormActionType::class, [
    'method' => 'POST',
    'icon' => fn (Post $post) => $post->isActive() ? 'lock-open' : 'lock',
    'variant' => fn (Post $post) => $post->isActive() ? 'success' : 'danger',
]);
```

### Variants in built-in themes

The tables below list Bootstrap 5 and Tabler classes. Without a variant, actions use `primary`, except `LinkDropdownItemActionType`, which gets no variant class. `base` ignores variants.

Link-based actions, [`LinkActionType`](../../reference/types/action/link.md) and [`LinkDropdownItemActionType`](../../reference/types/action/link-dropdown-item.md), support the following variants:

| Variant               | Class                   |
|-----------------------|-------------------------|
| `destructive`         | `link-danger`           |
| `danger`              | `link-danger`           |
| `primary`             | `link-primary`          |
| `secondary`           | `link-secondary`        |
| `success`             | `link-success`          |
| `info`                | `link-info`             |
| `warning`             | `link-warning`          |
| `light`               | `link-light`            |
| `dark`                | `link-dark`             |
| `emphasis`            | `link-body-emphasis`    |

Button-based actions, such as:

- [`ButtonActionType`](../../reference/types/action/button.md)
- [`FormActionType`](../../reference/types/action/form.md)
- [`ModalActionType`](../../reference/types/action/modal.md)
- [`DropdownActionType`](../../reference/types/action/dropdown.md)

...support following variants:

| Variant               | Class                   |
|-----------------------|-------------------------|
| `destructive`         | `btn-danger`            |
| `danger`              | `btn-danger`            |
| `primary`             | `btn-primary`           |
| `secondary`           | `btn-secondary`         |
| `success`             | `btn-success`           |
| `info`                | `btn-info`              |
| `warning`             | `btn-warning`           |
| `light`               | `btn-light`             |
| `dark`                | `btn-dark`              |
| `link`                | `btn-link`              |
| `outline-destructive` | `btn-outline-danger`    |
| `outline-danger`      | `btn-outline-danger`    |
| `outline-primary`     | `btn-outline-primary`   |
| `outline-secondary`   | `btn-outline-secondary` |
| `outline-success`     | `btn-outline-success`   |
| `outline-info`        | `btn-outline-info`      |
| `outline-warning`     | `btn-outline-warning`   |
| `outline-light`       | `btn-outline-light`     |
| `outline-dark`        | `btn-outline-dark`      |

daisyUI and Tailwind buttons support `primary`, `secondary`, `accent`, `neutral`, `info`, `success`, `warning`, `error`, `danger`, `destructive`, `ghost` and `link`.
Prefix one with `outline-` for an outlined button; Tailwind outlines only `primary`, `error`, `danger` and `destructive`.
Without a variant, row actions use `ghost` and other actions use `primary`.

Links in daisyUI and Tailwind support `primary`, `secondary`, `accent`, `neutral`, `info`, `success`, `warning`, `error`, `danger` and `destructive`. Without a variant, they use `primary`.
Dropdown items support the same variants in daisyUI. Tailwind colors them only for `primary`, `error`, `danger` and `destructive`.

### Variants in custom themes

There are multiple ways to support the variants, however, this is how built-in themes do it:

```twig
{% block action_button_control -%}
    {%- set variants = {
        destructive: 'btn-danger',
        danger: 'btn-danger',
        primary: 'btn-primary',
    }|merge(variants ?? {})|filter(e => e is not same as false) -%}
    
    {% set base_classes = base_classes ?? 'btn' %}
    {% set variant_classes = variant_classes ?? variants[variant ?? default_variant ?? 'primary'] ?? '' %}
    
    {% set attr = attr|merge({ 
        class: (base_classes ~ ' ' ~ variant_classes ~ ' ' ~ attr.class|default(''))|trim 
    }) %}
    
    {# ... #}
{%- endblock %}
```

The built-in themes allow for maximum flexibility, which you may not need in your custom theme.

### Adding variants to built-in themes

Assuming you're using the Bootstrap 5 theme, and you want to add a new variant called `custom` for [`ButtonActionType`](../../reference/types/action/button.md).
To achieve this, override the action block and add the new variant to the `variants` object:

```twig
{% block action_button_control -%}
    {% with { variants: { custom: 'btn-custom' } } %}
        {{ parent() }}
    {% endwith %}
{%- endblock %}
```

In this case, the `variants` variable gets merged with the built-in variants.

### Removing variants from built-in themes

Assuming you're using the Bootstrap 5 theme, and you want to remove a `info` variant from [`ButtonActionType`](../../reference/types/action/button.md).
To achieve this, override the action block and add the set the variant to `false` in the `variants` object:

```twig
{% block action_button_control -%}
    {% with { variants: { info: false } } %}
        {{ parent() }}
    {% endwith %}
{%- endblock %}
```

In this case, the `info` variant gets removed from the built-in variants, as the built-in themes filter out variants set to false.

### Changing default variant in built-in themes

Assuming you're using the Bootstrap 5 theme, and you want to change the default variant to `outline-primary` for [`ButtonActionType`](../../reference/types/action/button.md).
To achieve this, override the action block and provide `default_variant` variable:

```twig
{% block action_button_control -%}
    {% with { default_variant: 'outline-primary' } %}
        {{ parent() }}
    {% endwith %}
{%- endblock %}
```

Default variant is applied when the `variant` variable is set to `null` - for example, if `variant` option is not given. 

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