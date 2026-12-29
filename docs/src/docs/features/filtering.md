# Filtering

Data tables can be _filtered_ with [filters](../components/filters.md).

[[toc]]

## Toggling the feature

By default, the filtration feature is **enabled** for every data table.
This can be configured with the `filtration_enabled` option:

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    filtration:
      enabled: true
```

```php [Globally (PHP)]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'filtration' => [
                'enabled' => true,
            ],
        ],
    ]);
};
```

```php [For data table type]
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'filtration_enabled' => true,
        ]);
    }
}
```

```php [For specific data table]
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function index()
    {
        $dataTable = $this->createDataTable(
            type: ProductDataTableType::class, 
            query: $query,
            options: [
                'filtration_enabled' => true,
            ],
        );
    }
}
```
:::

::: tip Filtering is enabled, but submitting a filtration form does nothing? 
Ensure that the `handleRequest()` method of the data table is called:

```php
class ProductController
{
    public function index(Request $request)
    {
        $dataTable = $this->createDataTable(...);
        $dataTable->handleRequest($request); // [!code ++]
    }
}
```
:::

::: tip Writing filter URLs yourself?
**Dots in filter names become `:` in the URL.** On a table named `products`, the `author.name` filter reads `filter_products[author:name][value]`.
:::

## The filters dialog

**Every theme shows the filters in a dialog** that opens from the **Filters** button in the toolbar. The button is a funnel icon in every theme but `base`.

- The button shows how many dialog filters are active. Search and header filters don't count; their value shows where you typed it.
- The dialog lists the filters in two columns, one on phones. `base` always uses one. Its footer has **Clear all filters**, while a filter is active, and **Filter**.
- **Filter** applies the filters in the table's Turbo frame. The frame update closes the dialog.
- Esc, the close button and a click on the backdrop close the dialog. Focus moves into the dialog and back to the button.
- An invalid value reopens the dialog with its error; see [Validating filter values](#validating-filter-values).

The dialog needs the `dialog` Stimulus controller, the same as export and personalization. It's enabled by default; if you turned it off, turn it back on in `assets/controllers.json`:

```json
"@kreyu/data-table-bundle": {
    "dialog": {
        "enabled": true
    }
}
```

> Safari before 27.3 ignores `closedby="any"`, so a click on the backdrop doesn't close the dialog there. daisyUI closes it everywhere through its `modal-backdrop` form.

In browser tests, find the parts by their `data-testid`: `kreyu-filters-button`, `kreyu-filters-count`, `kreyu-filters-dialog`, `kreyu-filters-submit` and `kreyu-filters-clear`.

To restyle the button, the dialog or its footer, override the blocks in [Action bar blocks](../../reference/twig.md#action-bar-blocks).

## Staying on the current page

**Filtering goes back to the first page** and keeps the current "per page". To stay on the current page, set `should_reset_to_first_page` to `false` in the `filters_form` block of your theme:

```twig
{% block filters_form %}
    {% with { should_reset_to_first_page: false } %}
        {{ parent() }}
    {% endwith %}
{% endblock %}
```

`should_keep_per_page: false` drops "per page" the same way. Both default to `true`.

To change one form only, pass them to [`data_table_filters_form()`](../../reference/twig.md#data-table-filters-form):

```twig
{{ data_table_filters_form(filtration_form, { should_reset_to_first_page: false }) }}
```

## Column header filters

**Set `filter` on a column to render a filter in its header.**
The filter is named after the column and joins the regular filtration form, so it submits, persists and shows as a chip like any other filter:

```php
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\EntityFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;

$builder
    ->addColumn('name', TextColumnType::class, [
        'sort' => true,
        'filter' => StringFilterType::class,
        'filter_options' => [
            'operator_selectable' => true,
        ],
    ])
    ->addFilter('category', EntityFilterType::class) // stays in the filters dialog
;
```

- Selects, checkboxes and radio buttons in a header apply as soon as you change them.
- Text, number and date fields apply when you press Enter. The dialog's **Filter** button applies header filters too.
- Header filters don't show in the [filters dialog](#the-filters-dialog). If [personalization](personalization.md) hides the column, its filter moves back to the dialog.
- Sorting and pagination links keep header filter values.
- The filter queries the column's `property_path` when it's a string: `category?.name` → `category.name`. Index paths (`tags[0]`) fall back to the column name. Set `query_path` in `filter_options` to query something else.

::: warning
If a column filter and an `addFilter()` filter share a name, `getDataTable()` throws a `LogicException`. Remove one of them.
Search filters can't go in a header either, and throw the same way. They render in the search bar, so add them with `addFilter()`.
:::

::: tip Rendering a filter with your own widget?
`twig.form_themes` lose to the data table theme in filter forms. List your form theme in [`form_themes`](theming.md#your-form-themes) instead.
:::

::: tip Overriding `column_header_filter` without `parent()`?
Put `data-action="change->kreyu--data-table-bundle--state#submitOnChange"` on the element around the fields. Selects, checkboxes and radio buttons inside it then apply on change. Other fields ignore it.
:::

## Searching

**Call `setSearchHandler()` to add a search box to the table.** The handler gets the proxy query and the text the user typed.
This one searches products by name and description:

```php
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->setSearchHandler($this->search(...));
    }

    private function search(DoctrineOrmProxyQueryInterface $query, string $search): void
    {
        $queryBuilder = $query->getQueryBuilder();
        $parameterName = 'search_'.$query->getUniqueParameterId();

        $queryBuilder
            ->andWhere($queryBuilder->expr()->orX(
                $queryBuilder->expr()->like('product.name', ':'.$parameterName),
                $queryBuilder->expr()->like('product.description', ':'.$parameterName),
            ))
            ->setParameter($parameterName, '%'.$search.'%')
        ;
    }
}
```

- `product` is the alias you passed to `createQueryBuilder()`.
- `getUniqueParameterId()` keeps the parameter name apart from the ones other filters add.
- The handler runs only when the search box isn't empty.
- If the data is [a closure](data-sources.md#passing-a-closure), add a `SearchFilterType` filter instead, without a handler.
- With your own proxy query, the handler gets that query. See the [HTTP API example](data-sources.md#writing-a-proxy-query-for-an-http-api).

### The search filter

`setSearchHandler()` adds a [`SearchFilterType`](../../reference/types/filter/search.md) filter named `__search`, the `DataTableBuilderInterface::SEARCH_FILTER_NAME` constant. It submits and [persists](#saving-applied-filters) with the other filters, but renders in the action bar instead of the [filters dialog](#the-filters-dialog).

**Add the filter yourself to change its options.** The bundle then skips its own. Pass the handler too, since the filter requires it:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Type\SearchFilterType;

$builder->addFilter(DataTableBuilderInterface::SEARCH_FILTER_NAME, SearchFilterType::class, [
    'handler' => $this->search(...),
    'form_options' => [
        'attr' => ['placeholder' => 'Name or description'],
    ],
]);
```

To keep the handler but add no filter, turn the automatic filter off:

```php
$builder
    ->setSearchHandler($this->search(...))
    ->setAutoAddingSearchFilter(false)
;
```

Every `SearchFilterType` filter renders its own input in the search box, whatever its name.
Column header filters can't be search filters; see [Column header filters](#column-header-filters).

### Rendering the search box

The search box renders in the action bar, in the [`action_search`](../../reference/twig.md#action-bar-blocks) block:

- `action_search` renders each search input, then the `action_search_submit` block, then the [validation errors](#validating-filter-values) of the search filters.
- `action_search_submit` renders the search button. It submits the filter form, as pressing Enter in the input does.
- `action_search_submit_icon` renders the button's content: "Search" in `base`, a magnifier icon in the other themes.

Set classes and other attributes with `action_search_attr` (each input) and `action_search_submit_attr` (the button), without overriding the blocks. See [Action bar blocks](../../reference/twig.md#action-bar-blocks).

In browser tests, find the input by `data-testid="kreyu-search-input"` and the button by `data-testid="kreyu-search-submit"`.

A search doesn't count on the **Filters** button; see [Active filters](#active-filters).

## Validating filter values

**Add constraints to a filter's field with `form_options`.** Each filter is a regular Symfony form field, so `constraints` and `invalid_message` work as in any form:

```php
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\NumericFilterType;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

$builder->addFilter('stock', NumericFilterType::class, [
    'form_options' => [
        'constraints' => [new PositiveOrZero()],
    ],
]);
```

When a user submits an invalid value, like `-5` here or `abc` in a number field:

- No submitted filter applies. The table shows the [saved](#saving-applied-filters) or [default](#default-filtration) filters, or none.
- The form keeps what the user typed and shows each error under its filter: in the filters dialog, in the column header or under the search box.
- The filters dialog opens when one of its filters is invalid. Errors in a column header or the search box show there, without the dialog.

Errors of a filter's fields show once, under the whole filter. Every built-in theme renders them with `form_errors()`, so your [form themes](theming.md#your-form-themes) style them.

::: tip Writing your own request handler?
Pass the submitted filter form to the data table, so the view renders that form with its errors:

```php
$form = $dataTable->createFiltrationFormBuilder()->getForm();
$form->submit($data);

$dataTable->setFiltrationForm($form);

if ($form->isValid()) {
    $dataTable->filter($form->getData());
}
```
:::

## Active filters

**Every theme, `base` included, shows active filters as chips in the action bar.**
Click a chip to clear that filter, or the clear-all button in front of them.

Check for active filters in PHP:

```php
$filtrationData = $dataTable->getFiltrationData();

$filtrationData?->hasActiveFilters();                 // any filter
$filtrationData?->hasActiveFiltersExcept(['search']); // any filter but "search"
```

**Count only the filters in the dialog** with `active_non_search_filter_count`, the number on the **Filters** button.
It ignores [search filters](../../reference/types/filter/search.md) and filters in visible column headers, since their values show where the user typed them.
`has_active_non_search_filters` is `true` while that count is above 0:

```twig
{# templates/data_table/theme/acme.html.twig #}
{% block action_bar %}
    {{ parent() }}

    {% if has_active_non_search_filters %}
        <p>{{ active_non_search_filter_count }} filters applied</p>
    {% endif %}
{% endblock %}
```

## Saving applied filters

By default, the filtration feature [persistence](persistence.md) is **disabled** for every data table.

You can configure the [persistence](persistence.md) globally using the package configuration file, or its related options:

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    filtration:
      persistence_enabled: true
      # default if symfony/cache is installed, null otherwise
      persistence_adapter: kreyu_data_table.filtration.persistence.adapter.cache
      # default: your PersistenceSubjectProviderInterface alias, or this one if symfony/security-bundle is installed, null otherwise
      persistence_subject_provider: kreyu_data_table.persistence.subject_provider.token_storage
```

```php [Globally (PHP)]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'filtration' => [
                'persistence_enabled' => true,
                // default if symfony/cache is installed, null otherwise
                'persistence_adapter' => 'kreyu_data_table.filtration.persistence.adapter.cache',
                // default: your PersistenceSubjectProviderInterface alias, or this one if symfony/security-bundle is installed, null otherwise
                'persistence_subject_provider' => 'kreyu_data_table.persistence.subject_provider.token_storage',
            ],
        ],
    ]);
};
```

```php [For data table type]
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function __construct(
        #[Autowire(service: 'kreyu_data_table.filtration.persistence.adapter.cache')]
        private PersistenceAdapterInterface $persistenceAdapter,
        #[Autowire(service: 'kreyu_data_table.persistence.subject_provider.token_storage')]
        private PersistenceSubjectProviderInterface $persistenceSubjectProvider,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'filtration_persistence_enabled' => true,
            'filtration_persistence_adapter' => $this->persistenceAdapter,
            'filtration_persistence_subject_provider' => $this->persistenceSubjectProvider,
        ]);
    }
}
```

```php [For specific data table]
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function __construct(
        #[Autowire(service: 'kreyu_data_table.filtration.persistence.adapter.cache')]
        private PersistenceAdapterInterface $persistenceAdapter,
        #[Autowire(service: 'kreyu_data_table.persistence.subject_provider.token_storage')]
        private PersistenceSubjectProviderInterface $persistenceSubjectProvider,
    ) {
    }
    
    public function index()
    {
        $dataTable = $this->createDataTable(
            type: ProductDataTableType::class, 
            query: $query,
            options: [
                'filtration_persistence_enabled' => true,
                'filtration_persistence_adapter' => $this->persistenceAdapter,
                'filtration_persistence_subject_provider' => $this->persistenceSubjectProvider,
            ],
        );
    }
}
```
:::

### Adding filters loaded from persistence to URL

By default, the filters loaded from the persistence are not visible in the URL.

It is recommended to make sure the **state** controller is enabled in your `assets/controllers.json`,
which will automatically append the filters to the URL, even if multiple data tables are visible on the same page. It's enabled by default.

```json
{
    "controllers": {
        "@kreyu/data-table-bundle": {
            "state": {
                "enabled": true
            }
        }
    }
}
```

## Default filtration

The default filtration data can be overridden using the data table builder's `setDefaultFiltrationData()` method:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->setDefaultFiltrationData(new FiltrationData([
            'name' => new FilterData(value: 'John', operator: Operator::Contains),
        ]));
        
        // or by creating the filtration data from an array:
        $builder->setDefaultFiltrationData(FiltrationData::fromArray([
            'name' => ['value' => 'John', 'operator' => 'contains'],
        ]));
    }
}
```

`FiltrationData::fromArray()` reads an array with a `value` key as filter data, with an optional `operator`.
Any other value becomes the filter value as it is, for example `'John'`, `[1, 2]` or `['from' => $from, 'to' => $to]`.

## Events

The following events are dispatched when `filter()` method of the [`DataTableInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/DataTableInterface.php) is called:

::: info PRE_FILTER
Dispatched before the filtration data is applied to the query.
Can be used to modify the filtration data, e.g. to force application of some filters.

**See**: [`DataTableEvents::PRE_FILTER`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTableEvents.php)
:::

::: info POST_FILTER
Dispatched after the filtration data is applied to the query and saved if the filtration persistence is enabled;
Can be used to execute additional logic after the filters are applied.

**See**: [`DataTableEvents::POST_FILTER`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTableEvents.php)
:::

If the request has no filters, the table still filters once, with the saved, default or empty filtration data, and dispatches both events.
Before the first `PRE_FILTER`, it dispatches `PRE_INITIALIZE`.

The dispatched events are instance of the [`DataTableFiltrationEvent`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTableFiltrationEvent.php):

```php
use Kreyu\Bundle\DataTableBundle\Event\DataTableFiltrationEvent;

class DataTableFiltrationListener
{
    public function __invoke(DataTableFiltrationEvent $event): void
    {
        $dataTable = $event->getDataTable();
        $filtrationData = $event->getFiltrationData();
        
        // for example, modify the filtration data, then save it in the event
        $event->setFiltrationData($filtrationData); 
    }
}
```

To register the listener, see [Registering event listeners](extensibility.md#registering-event-listeners).
