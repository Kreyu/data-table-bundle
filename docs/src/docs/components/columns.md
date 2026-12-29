# Columns

[[toc]]

## Adding columns

To add a column, use the data table builder's `addColumn()` method:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateTimeColumnType;

class UserDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('id', NumberColumnType::class)
            ->addColumn('name', TextColumnType::class, [
                'label' => 'Full name',
            ])
            ->addColumn('createdAt', DateTimeColumnType::class, [
                'format' => 'Y-m-d H:i:s',            
            ])
        ;
    }
}
```

This method accepts _three_ arguments:

- column name;
- column type — with a fully qualified class name; leave it out for `TextColumnType`;
- column options — defined by the column type, used to configure the column;

For reference, see [available column types](../../reference/types/column.md).

## Setting HTML attributes

**Pass HTML attributes to a column with three options:**

| Option                                                                       | Lands on                                                   | Callable |
|------------------------------------------------------------------------------|------------------------------------------------------------|----------|
| [`header_attr`](../../reference/types/column/column.md#header-attr)          | Header cell (`<th>`)                                       | No       |
| [`value_cell_attr`](../../reference/types/column/column.md#value-cell-attr)  | Value cell (`<td>`)                                        | Yes      |
| [`value_attr`](../../reference/types/column/column.md#value-attr)            | Element inside `<td>`: a `<span>` for text, `<a>` for links | Yes      |

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;

$builder->addColumn('quantity', NumberColumnType::class, [
    'header_attr' => ['class' => 'text-end'],
    'value_cell_attr' => ['class' => 'text-end'],
    'value_attr' => ['class' => 'fw-bold'],
]);
```

In the `base` theme, this renders:

```html
<th class="text-end">…</th>
<td class="text-end"><span class="fw-bold">12</span></td>
```

**Pass a callable to `value_cell_attr` or `value_attr` to set attributes per row.** It gets the column value and the whole row, and returns the attributes:

```php
use App\Entity\Product;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;

$builder->addColumn('quantity', NumberColumnType::class, [
    'value_cell_attr' => fn (?int $quantity, Product $product) => [
        'class' => $quantity === 0 ? 'table-danger' : '',
    ],
    'value_attr' => fn (?int $quantity, Product $product) => [
        'title' => $product->isDisabled() ? 'Not for sale' : false,
    ],
]);
```

- The column value is the one read from `property_path` or `getter`, before the `formatter` runs. It's `null` when the row has no value.
- Empty `class` and `id` values and `false` drop the attribute. See [Rendering HTML attributes](../features/theming.md#rendering-html-attributes).
- `header_attr` takes an array only: one `<th>` serves every row.
- Themes keep your classes. On number and money columns, every theme except `base` puts `text-end` in front of your `header_attr` classes and wraps the value in a right-aligned `<div>`.

To set attributes on other parts of the table, such as the root element or the filter chips, see [Adding HTML attributes](../features/theming.md#adding-html-attributes).

## Creating column types

If [built-in column types](../../reference/types/column.md) are not enough, you can create your own. 
In following chapters, we'll be creating a column that renders a phone number stored as an object:

```php
readonly class PhoneNumber
{
    public function __construct(
        public string $nationalNumber,
        public string $countryCode,
    ) {}
}
```

Column types are classes that implement [`ColumnTypeInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/ColumnTypeInterface.php), although, it's better to extend from the [`AbstractColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/AbstractColumnType.php):

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\AbstractColumnType;

class PhoneNumberColumnType extends AbstractColumnType
{
}
```

<div class="tip custom-block" style="padding-top: 8px;">

Recommended namespace for the column type classes is `App\DataTable\Column\Type\`.

</div>

### Column type inheritance

Because our phone number column fundamentally renders as a text, let's base it off the built-in [`TextColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/TextColumnType.php).
Provide the fully-qualified class name of the parent type in the `getParent()` method:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\AbstractColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;

class PhoneNumberColumnType extends AbstractColumnType
{
    public function getParent(): ?string
    {
        return TextColumnType::class;
    }
}
```

::: tip
If you take a look at the [`AbstractColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/AbstractColumnType.php),
you'll see that `getParent()` method returns fully-qualified name of the [`ColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/ColumnType.php) type class.
This type defines all basic options, such as `label` and `value_attr`.
:::

Share behavior through `getParent()`, not PHP inheritance: built-in column types are `final`.

### Rendering the column type

Each column type renders from a [column template](../features/theming.md#column-templates). Its `value` block renders the cell, its `header` block the `<th>`.
Without a template of its own, our type renders with the parent's `@KreyuDataTable/column/text.html.twig`, which needs a value that can be cast to string.

Give it a template that formats the `PhoneNumber` object and then renders the text template through <code v-pre>{{ parent() }}</code>:

```twig
{# templates/data_table/column/phone_number.html.twig #}
{% extends '@KreyuDataTable/column/text.html.twig' %}

{% block value %}
    {% if value %}
        {% set value = '+' ~ value.countryCode ~ ' ' ~ value.nationalNumber %}
    {% endif %}

    {{ parent() }}
{% endblock %}
```

Point the type at it with the `template` option. Column templates live in `templates/data_table/column/`, so pass the path from `templates/`:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\AbstractColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PhoneNumberColumnType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', 'data_table/column/phone_number.html.twig');
    }

    public function getParent(): ?string
    {
        return TextColumnType::class;
    }
}
```

Phone numbers now render as `<span>+420 123456789</span>`.

::: tip
Extend the parent type's template and call <code v-pre>{{ parent() }}</code>, so your column keeps the parent's markup and attributes.
To change a single column instead of a whole type, pass `template` in `addColumn()`.
To style the column per theme, see [Theming a custom column](../features/theming.md#theming-a-custom-column).
:::

### Adding configuration options

Column type options allow to configure the behavior of the column types.
The options are defined in the `configureOptions()` method, using the [OptionsResolver component](https://symfony.com/doc/current/components/options_resolver.html).

Imagine, that you want to determine whether the country code should be rendered. This could be achieved by using a `show_country_code` option:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\AbstractColumnType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PhoneNumberColumnType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            // define available options and their default values
            ->setDefaults([
                'template' => 'data_table/column/phone_number.html.twig',
                'show_country_code' => true,
            ])
            // optionally you can restrict type of the options
            ->setAllowedTypes('show_country_code', 'bool')
        ;
    }
}
```

Now you can configure the new option when using the column type:

```php
class UserDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            // ...
            ->addColumn('phone', PhoneNumberColumnType::class, [
                'show_country_code' => false,
            ])
        ;
    }
}
```

### Passing variables to the template

Now, the `show_country_code` option is defined, but is not utilized by the system in any way.
In our case, we'll pass the options to the view, and use them to render the template itself:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\AbstractColumnType;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;

class PhoneNumberColumnType extends AbstractColumnType
{
    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        $view->vars['show_country_code'] = $options['show_country_code'];
    }
}
```

Now use the new variable in the column template:

```diff
 {# templates/data_table/column/phone_number.html.twig #}
 {% extends '@KreyuDataTable/column/text.html.twig' %}

 {% block value %}
     {% if value %}
-        {% set value = '+' ~ value.countryCode ~ ' ' ~ value.nationalNumber %}
+        {% set value = show_country_code
+            ? '+' ~ value.countryCode ~ ' ' ~ value.nationalNumber
+            : value.nationalNumber %}
     {% endif %}

     {{ parent() }}
 {% endblock %}
```

## Column type extensions

Column type extensions allows modifying configuration of the existing column types, even the built-in ones.
Let's assume, that we want to add a `trim` option, which will automatically apply the PHP `trim` method
on every column type in the system that uses [`TextColumnType`](../../reference/types/column/text.md) as its parent. 

Column type extensions are classes that implement [`ColumnTypeExtensionInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Extension/ColumnTypeExtensionInterface.php). 
However, it's better to extend from the [`AbstractColumnTypeExtension`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Extension/AbstractColumnTypeExtension.php):

```php
use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Column\Extension\AbstractColumnTypeExtension;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TrimColumnTypeExtension extends AbstractColumnTypeExtension
{
    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        $value = $view->vars['value'];
        
        if (!$options['trim'] || !is_string($value)) {
            return;
        }
        
        $view->vars['value'] = trim($value);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('trim', true)
            ->setAllowedTypes('trim', 'bool')
        ;
    }
    
    public static function getExtendedTypes(): iterable
    {
        return [TextColumnType::class];
    }
}
```

Now, automatically, the [`TextColumnType`](../../reference/types/column/text.md) type, as well as every other type that uses it as a parent, have a `trim` option available,
and its value is trimmed based on this option.

If your extension aims to cover every column type in the system, provide the base [`ColumnType`](../../reference/types/column/column.md) in the `getExtendedTypes()` method.  

## Formatting dates

If your app shows dates the same way everywhere, set the format once instead of in each date column:

::: code-group
```yaml [YAML]
# config/packages/kreyu_data_table.yaml
kreyu_data_table:
  defaults:
    date_format: 'j. n. Y'
    date_time_format: 'j. n. Y H:i'
```

```php [PHP]
// config/packages/kreyu_data_table.php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'date_format' => 'j. n. Y',
            'date_time_format' => 'j. n. Y H:i',
        ],
    ]);
};
```
:::

`date_format` applies to [`DateColumnType`](../../reference/types/column/date.md) and [`DatePeriodColumnType`](../../reference/types/column/date-period.md), `date_time_format` to [`DateTimeColumnType`](../../reference/types/column/date-time.md). Exports use them too. The `format` option of a column still wins.

**To decide the text in PHP, decorate `DateFormatterInterface`.** This example shows full ISO dates in the audit log and leaves the other tables as they are:

```php
// src/DataTable/AuditLogDateFormatter.php
namespace App\DataTable;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\DateFormatterInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

#[AsDecorator(DateFormatterInterface::class)]
class AuditLogDateFormatter implements DateFormatterInterface
{
    public function __construct(
        private readonly DateFormatterInterface $inner,
    ) {
    }

    public function format(\DateTimeInterface $date, string $format, ColumnInterface $column): string
    {
        $dataTableName = $column->getDataTable()->getName();

        if ($dataTableName === 'audit_log') {
            return $date->format(\DateTimeInterface::ATOM);
        }

        return $this->inner->format($date, $format, $column);
    }
}
```

- `$date` is already in the column's timezone.
- `$format` is the column's `format` option, or the configured default.
- `$column` gives you the column's name, its options (`$column->getConfig()->getOption('timezone')`) and its data table.

A column's own `formatter` option skips the service. Date periods call it twice, once for each date.

## Translating column values

By default, except for the [BooleanColumnType](../../reference/types/column/boolean.md), column values are not translated.

To enable translation, set the `value_translation_domain` to value other than `false`: a domain, or `null` to use the data table's domain:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;

$builder->addColumn('category', TextColumnType::class, [
    'value_translation_domain' => 'product',
]);
```

In more complex cases, you may want to use a custom translation key, instead of translating the value itself.
Let's assume that we have a column that retrieves an amount of months. We want to translate it to display like "1 month" or "2 months".
First, we create a translation key in the `product` translation domain:

```yaml
# translations/product+intl-icu.en.yaml
number_of_months: >-
  {months, plural,
      =1 {# month}
      other {# months}
  }
```

Now, when defining the column, provide following options:
- `value_translation_key` to provide the `number_of_months` key,
- `value_translation_domain` to provide the `product` domain and enable translation,
- `value_translation_parameters` to provide the `months` variable; a callable gets the column value and the row.

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;

$builder->addColumn('months', TextColumnType::class, [
    'value_translation_key' => 'number_of_months',
    'value_translation_domain' => 'product',
    'value_translation_parameters' => fn (int $value) => [
        'months' => $value,
    ],
]);
```

Alternatively, if the column value implements the Symfony's [translatable contract](https://github.com/symfony/translation-contracts/blob/main/TranslatableInterface.php),
the value will be translated without additional configuration, for example:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use function Symfony\Component\Translation\t;

$builder->addColumn('months', TextColumnType::class, [
    'formatter' => fn (int $value) => t('number_of_months', [
        'months' => $value,
    ], 'product'),
]);
```

## Form fields in cells

Render a Symfony form field in each row, for example to edit the stock of every product on the page and save them with one button.

Keep the table out of your `<form>`. Row actions with `method: POST` render their own `<form>`, and browsers drop a form nested in another one.
Render your form's tag next to the table instead, and link the fields to it with the HTML `form` attribute.

Add a form type for one row:

```php
// src/Form/ProductStockType.php
use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductStockType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('stock', IntegerType::class, [
            'empty_data' => '0',
            'attr' => ['min' => 0],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', Product::class);
    }
}
```

`empty_data` saves an emptied field as `0`. Without it, the form calls `setStock(null)` and fails.

Give the data table type a `stock_form` option, create its view in `buildView()`, and add a column for the field.
`value_attr` links each field to the form with the id `products-form`:

```php
// src/DataTable/Type/ProductDataTableType.php
use Kreyu\Bundle\DataTableBundle\Column\Type\ColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class)
            ->addColumn('stock', ColumnType::class, [
                'template' => 'data_table/column/stock_field.html.twig',
                'value_attr' => ['form' => 'products-form'],
            ])
        ;
    }

    public function buildView(DataTableView $view, DataTableInterface $dataTable, array $options): void
    {
        $view->vars['stock_form'] = $options['stock_form']->createView();
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->define('stock_form')
            ->required()
            ->allowedTypes(FormInterface::class)
        ;
    }
}
```

Render the row's field in the column template:

```twig
{# templates/data_table/column/stock_field.html.twig #}
{% extends '@KreyuDataTable/column/column.html.twig' %}

{% block value %}
    {{ form_widget(data_table.vars.stock_form[row.data.id].stock, { attr: attr }) }}
{% endblock %}
```

In the controller, fill the form with the rows of the page the table shows, keyed by id:

```php
// src/Controller/ProductController.php
use App\DataTable\Type\ProductDataTableType;
use App\Entity\Product;
use App\Form\ProductStockType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\DataTableTurboResponseTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    use DataTableTurboResponseTrait;

    public function index(
        Request $request,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $form = $this->createForm(CollectionType::class, options: [
            'entry_type' => ProductStockType::class,
            'allow_delete' => true,
        ]);

        $queryBuilder = $productRepository->createQueryBuilder('product');

        $dataTable = $this->createDataTable(ProductDataTableType::class, $queryBuilder, [
            'stock_form' => $form,
        ]);
        $dataTable->handleRequest($request);
        $dataTable->initialize();

        $products = [];

        /** @var Product $product */
        foreach ($dataTable->getItems() as $product) {
            $products[$product->getId()] = $product;
        }

        $form->setData($products);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirect($request->getUri(), Response::HTTP_SEE_OTHER);
        }

        if ($dataTable->isRequestFromTurboFrame()) {
            return $this->createDataTableTurboResponse($dataTable);
        }

        return $this->render('product/index.html.twig', [
            'products' => $dataTable->createView(),
            'form' => $form,
        ]);
    }
}
```

- `initialize()` applies the saved page, sorting and filters, so `getItems()` returns the rows the table shows.
- Product ids key the fields, so a field can't save into another product once the table shows other rows.
- `allow_delete` leaves a product alone when its field is missing from the request, instead of saving it as empty.
- Paging, sorting and filtering send a [Turbo Frame request](../features/asynchronicity.md#server-side-responses-for-turbo-frames), answered with the table only. That's why the table renders the fields from its `stock_form` option.
- Pass the form itself to `render()`. After an invalid submit, Symfony then answers with status 422, which Turbo needs to show the page again.

Render the form's tag after the table, with the CSRF token and the Save button inside:

```twig
{# templates/product/index.html.twig #}
{{ data_table(products) }}

{{ form_start(form, { attr: { id: 'products-form' } }) }}
    {{ form_widget(form._token) }}
    <button>Save</button>
{{ form_end(form, { render_rest: false }) }}
```

The form has no `action`, so Save posts to the URL in the address bar. Paging, sorting and filtering update that URL, so the controller rebuilds the rows you see.
`render_rest: false` keeps `form_end()` from rendering every field again, so render `_token` yourself.

::: warning
Changes you haven't saved are lost when you page, sort or filter.
:::
