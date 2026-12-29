# Pagination

The data tables can be _paginated_, which is crucial when working with large data sources.

[[toc]]

## Toggling the feature

By default, the pagination feature is **enabled** for every data table.
This can be configured thanks to the `pagination_enabled` option:

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    pagination:
      enabled: true
```

```php [Globally (PHP)]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'pagination' => [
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
            'pagination_enabled' => true,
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
                'pagination_enabled' => true,
            ],
        );
    }
}
```
:::

::: tip If you don't see the pagination controls, make sure your data table has enough records!
By default, every page contains 25 records.
Built-in themes display pagination controls only when the data table contains more than one page.
Also, remember that you can [change the default pagination data](#default-pagination), reducing the per-page limit.
:::

::: tip Pagination is enabled, but changing the page does nothing?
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

## Saving applied pagination

By default, the pagination feature [persistence](persistence.md) is **disabled** for every data table.

You can configure the [persistence](persistence.md) globally using the package configuration file, or its related options:

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    pagination:
      persistence_enabled: true
      # default if symfony/cache is installed, null otherwise
      persistence_adapter: kreyu_data_table.pagination.persistence.adapter.cache
      # default: your PersistenceSubjectProviderInterface alias, or this one if symfony/security-bundle is installed, null otherwise
      persistence_subject_provider: kreyu_data_table.persistence.subject_provider.token_storage
```

```php [Globally (PHP)]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'pagination' => [
                'persistence_enabled' => true,
                // default if symfony/cache is installed, null otherwise
                'persistence_adapter' => 'kreyu_data_table.pagination.persistence.adapter.cache',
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
        #[Autowire(service: 'kreyu_data_table.pagination.persistence.adapter.cache')]
        private PersistenceAdapterInterface $persistenceAdapter,
        #[Autowire(service: 'kreyu_data_table.persistence.subject_provider.token_storage')]
        private PersistenceSubjectProviderInterface $persistenceSubjectProvider,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'pagination_persistence_enabled' => true,
            'pagination_persistence_adapter' => $this->persistenceAdapter,
            'pagination_persistence_subject_provider' => $this->persistenceSubjectProvider,
        ]);
    }
}
```

```php [For specific data table]
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function __construct(
        #[Autowire(service: 'kreyu_data_table.pagination.persistence.adapter.cache')]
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
                'pagination_persistence_enabled' => true,
                'pagination_persistence_adapter' => $this->persistenceAdapter,
                'pagination_persistence_subject_provider' => $this->persistenceSubjectProvider,
            ],
        );
    }
}
```
:::

### Adding pagination loaded from persistence to URL

By default, the pagination loaded from the persistence is not visible in the URL.

It is recommended to make sure the **state** controller is enabled in your `assets/controllers.json`,
which will automatically append the pagination parameters to the URL, even if multiple data tables are visible on the same page.
It's enabled by default:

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

## Default pagination

By default, data tables open on page 1 with 25 records per page.
If you want another page size, set the `per_page` option, or its default for every data table:

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    pagination:
      per_page: 50
```

```php [Globally (PHP)]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'pagination' => [
                'per_page' => 50,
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
            'per_page' => 50,
        ]);
    }
}
```
:::

To show every row on one page, set the `per_page` option to `null`. Links that don't carry a limit keep it.

To open a data table on another page, use the builder's `setDefaultPaginationData()` method. It replaces the `per_page` option:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->setDefaultPaginationData(new PaginationData(
            page: 2, 
            perPage: 50,
        ));
        
        // or by creating the pagination data from an array:
        $builder->setDefaultPaginationData(PaginationData::fromArray([
            'page' => 2, 
            'per_page' => 50,
        ]));
    }
}
```

`fromArray()` without `per_page` shows every row.

## Configuring items per page

The per-page limit choices can be configured using the `per_page_choices` option.
Those choices will be rendered inside a select field, next to the pagination controls.
By default, the choices are `[10, 25, 50, 100]`.

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    pagination:
      per_page_choices: [10, 25, 50, 100]
```

```php [Globally (PHP)]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'pagination' => [
                'per_page_choices' => [10, 25, 50, 100],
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
            'per_page_choices' => [10, 25, 50, 100],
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
                'per_page_choices' => [10, 25, 50, 100],
            ],
        );
    }
}
```
:::

Per-page values from the request that aren't one of the choices fall back to the default per-page limit.

Setting `per_page_choices` to an empty array hides the per-page select field and accepts any per-page value from the request.

A link can set the limit alone, without a page number (e.g. `?limit_products=50`). It opens the first page.
A link with a page number alone (e.g. `?page_products=2`) keeps the limit the user [saved](persistence.md).

Changing the per-page limit goes back to the first page. To keep the current page, override the `pagination_per_page_form` block in [your theme](theming.md#your-own-theme):

```twig
{% block pagination_per_page_form %}
    {% with { should_reset_to_first_page: false } %}
        {{ parent() }}
    {% endwith %}
{% endblock %}
```

## Configuring the visible page range

The pagination controls show a window of page numbers around the current page.
`page_visible_range` controls how many page numbers are shown on **each side** of the current
page — the default of `3` shows up to 7 numbers (current ± 3), shifting to stay within range near the
first and last page.

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    pagination:
      page_visible_range: 3
```

```php [Globally (PHP)]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'pagination' => [
                'page_visible_range' => 3,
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
            'page_visible_range' => 3,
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
                'page_visible_range' => 3,
            ],
        );
    }
}
```
:::

::: tip
Setting `page_visible_range` to `0` shows only the current page number (the first/previous/next/last
controls remain). The value must be `0` or greater.
:::

## Keyset pagination

Turn on keyset pagination for large Doctrine ORM tables. The previous and next links then carry a cursor, and the database seeks to the page with `WHERE` instead of skipping rows with `OFFSET`. Deep pages load as fast as the first one.

::: code-group
```php [For data table type]
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'keyset' => ['createdAt', 'id'],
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
                'keyset' => ['createdAt', 'id'],
            ],
        );
    }
}
```
:::

| `keyset`              | Orders the pages by                                                                                                   |
|-----------------------|-----------------------------------------------------------------------------------------------------------------------|
| `false` (default)     | Nothing extra. Pages load by `OFFSET`.                                                                                |
| `true`                | The entity identifier. Accepted for `integer`, `smallint`, `bigint` and `ulid` columns, and for properties typed `UuidV7`, `UuidV6` or `Ulid`. |
| `['createdAt', 'id']` | These non-nullable fields of the root entity.                                                                         |

The table's sorting comes first. The bundle appends the keyset fields the sorting doesn't use yet, in ascending order, then the identifier if the last field isn't unique, so no two rows tie.
To show the newest rows first, sort by `createdAt` descending, for example with a [default sorting](sorting.md#default-sorting).

Users see the same table as before: page numbers, the last-page link, the "Showing 26 - 50 of 1 000" counter and the per-page select stay. The cursor travels in the `cursor_<name>` query parameter; rename it with [`parameter_names`](../../reference/types/data-table.md#parameter-names). "Export all pages" reads the rows in cursor batches.

::: warning Keyset fields must be non-nullable fields of the root entity
Otherwise the table throws a `LogicException` when it loads its rows, with the field and the entity in the message. The same happens for `true` on a composite identifier or one whose order isn't sortable.
:::

::: warning `true` doesn't accept a plain `Uuid` identifier
The mapping doesn't say which UUID version the property holds. If your ids are version 7 UUIDs, Symfony's default since 7.0, type the property as `UuidV7`:

```diff
     #[ORM\Id]
     #[ORM\Column(type: UuidType::NAME)]
-    private Uuid $id;
+    private UuidV7 $id;
```

Otherwise, list fields that end with a unique one: `'keyset' => ['createdAt', 'id']`. For a composite identifier, list all its fields: `'keyset' => ['orderNumber', 'lineNumber']`.
:::

::: tip
Doctrine turns the query cache off for every keyset page, so it parses the DQL on each request.
The page number counts the clicks from page 1. Rows added or deleted in the meantime shift the rows against the page number and the counter.
:::

### Pages that load by offset

Only previous and next links carry a cursor. These requests load by `OFFSET`, as without `keyset`:

| Request                                                              | Why                                                                       |
|----------------------------------------------------------------------|---------------------------------------------------------------------------|
| Page number link, last-page link                                     | No cursor points at that page.                                            |
| Previous and next links of such a page                               | Cursor links come back once the user returns to page 1.                   |
| Page restored from [persistence](#saving-applied-pagination)         | Persistence saves the page number, not the cursor.                        |
| Edited or expired link                                               | The bundle drops a cursor whose signature doesn't match. See below.       |
| Sorting by a related, nullable or computed column                    | Keyset can't seek on it. The next request with another sorting uses cursors again. |
| Queries with array hydration or scalar `select` expressions          | Cursors are built from the root entity.                                   |

Tables on array data (`ArrayProxyQuery`) ignore `keyset`: the rows are already in memory, so they're sliced as before and always counted.

### Signed cursor links

Cursor links are signed with a key derived from `kernel.secret`. If someone edits the URL, or the link is older than 1 day, the bundle drops the cursor and loads the page by its number.

> Symfony 6.4's `UriSigner` can't expire links, so cursor links never expire there.

### Skipping the count

Set `keyset_without_count` to skip the `COUNT` query too:

```php
$resolver->setDefaults([
    'keyset' => ['createdAt', 'id'],
    'keyset_without_count' => true,
]);
```

The footer then shows "Showing 26 - 50" without a total, the first, previous and next links, and no page numbers or last-page link. `keyset_without_count` does nothing while `keyset` is `false`.

> On Doctrine ORM 3.7, [requests that load by offset](#pages-that-load-by-offset) still run the `COUNT` query. ORM 3.8 and newer skip it there too.

## Replacing the pagination factory

The [`Pagination`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Pagination/Pagination.php)
object is built through the `kreyu_data_table.pagination.factory` service, which implements
[`PaginationFactoryInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Pagination/PaginationFactoryInterface.php).
You can **decorate** it to tweak how pagination is created, or **replace** it entirely with your own
implementation — for example, to return a custom `Pagination` subclass.

The simplest approach is to decorate the default service:

```php
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationContext;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

#[AsDecorator('kreyu_data_table.pagination.factory')]
class CustomPaginationFactory implements PaginationFactoryInterface
{
    public function __construct(
        private PaginationFactoryInterface $inner,
    ) {
    }

    public function create(PaginationContext $context): PaginationInterface
    {
        // delegate to the default factory, or build your own PaginationInterface here
        return $this->inner->create($context);
    }
}
```

::: warning
Do not catch `CurrentPageOutOfRangeException` inside the factory — the data table relies on it being
thrown to reset an out-of-range page back to the first one.
:::

::: warning
If you build your own `PaginationInterface`, pass on the context's `nextPageCursor`, `previousPageCursor` and `hasNextPage`.
Without them, [keyset](#keyset-pagination) links load by offset, and tables with `keyset_without_count` show no next link.
`totalItemCount` is `null` on those tables; return `null` from `getTotalItemCount()` and `getPageCount()` then.
:::

To swap the factory for a single data table type (or a specific data table), set the `pagination_factory`
option to your service instead of decorating the default:

```php
use App\DataTable\Pagination\ProductPaginationFactory;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function __construct(
        // your class, because PaginationFactoryInterface autowires the default factory
        private ProductPaginationFactory $paginationFactory,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'pagination_factory' => $this->paginationFactory,
        ]);
    }
}
```

To use it for every data table, set `defaults.pagination.pagination_factory` to your service id in the package configuration.

## Events

The following events are dispatched when `paginate()` method of the [`DataTableInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/DataTableInterface.php) is called:

::: info PRE_PAGINATE
Dispatched before the pagination data is applied to the query.
Can be used to modify the pagination data, e.g. to force specific page or a per-page limit.

**See**: [`DataTableEvents::PRE_PAGINATE`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTableEvents.php)
:::

::: info POST_PAGINATE
Dispatched after the pagination data is applied to the query and saved if the pagination persistence is enabled.
Can be used to execute additional logic after the pagination is applied.

**See**: [`DataTableEvents::POST_PAGINATE`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTableEvents.php)
:::

The dispatched events are instance of the [`DataTablePaginationEvent`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTablePaginationEvent.php):

```php
use Kreyu\Bundle\DataTableBundle\Event\DataTablePaginationEvent;

class DataTablePaginationListener
{
    public function __invoke(DataTablePaginationEvent $event): void
    {
        $dataTable = $event->getDataTable();
        $paginationData = $event->getPaginationData();
        
        // for example, modify the pagination data, then save it in the event
        $event->setPaginationData($paginationData); 
    }
}
```

To register the listener, see [Registering event listeners](extensibility.md#registering-event-listeners).
