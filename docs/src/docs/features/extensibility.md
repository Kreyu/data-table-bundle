# Extensibility

There are multiple concepts that can be modified for a specific case.

[[toc]]

## Request handlers

The data tables by default have no clue about the requests.
To solve this problem, a request can be handled by the data table using the `handleRequest()` method.
This means an underlying request handler will be called, extracting the required data from the request,
and calling methods such as `sort()` or `paginate()` on the data table.

### Built-in request handlers

This bundle comes with [HttpFoundationRequestHandler](https://github.com/Kreyu/data-table-bundle/blob/main/src/Request/HttpFoundationRequestHandler.php),
which supports the [request object](https://github.com/symfony/http-foundation/blob/6.4/Request.php) common for the Symfony applications:

```php
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function index(Request $request)
    {
        $dataTable = $this->createDataTable(ProductDataTableType::class);
        $dataTable->handleRequest($request);
    }
}
```

### Creating request handlers

To create a request handler, create a class that implements [RequestHandlerInterface](https://github.com/Kreyu/data-table-bundle/blob/main/src/Request/RequestHandlerInterface.php):

```php
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;

class CustomRequestHandler implements RequestHandlerInterface
{
    public function handle(DataTableInterface $dataTable, mixed $request = null): void
    {
        // Call desired methods with arguments based on the data from $request
        $dataTable->paginate(...);
        $dataTable->sort(...);
        $dataTable->personalize(...);
        $dataTable->filter(...);
        $dataTable->export(...); 
    }
}
```

<div class="tip custom-block" style="padding-top: 8px;">

The recommended namespace for the request handlers is `App\DataTable\Request`.

</div>

You can apply this request handler globally using the configuration file, or use `request_handler` option:

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    # this should be a service id - which is class by default
    request_handler: 'App\DataTable\Request\CustomRequestHandler'
```

```php [Globally (PHP)]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            // this should be a service id - which is class by default
            'request_handler' => 'App\DataTable\Request\CustomRequestHandler',
        ],
    ]);
};
```

```php [For data table type]
use App\DataTable\Request\CustomRequestHandler;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function __construct(
        private CustomRequestHandler $requestHandler,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'request_handler' => $this->requestHandler,
        ]);
    }
}
```

```php [For specific data table]
use App\DataTable\Request\CustomRequestHandler;
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function __construct(
        private CustomRequestHandler $requestHandler,
    ) {
    }
    
    public function index()
    {
        $dataTable = $this->createDataTable(
            type: ProductDataTableType::class, 
            query: $query,
            options: [
                'request_handler' => $this->requestHandler,
            ],
        );
    }
}
```
:::

## Proxy queries

This bundle is data source agnostic, meaning it is not tied to any specific ORM, such as Doctrine ORM.
This is accomplished thanks to **proxy queries**, which work as an adapter for the specific data source.

### Creating custom proxy query

To create a custom proxy query, create a class that implements [ProxyQueryInterface](https://github.com/Kreyu/data-table-bundle/blob/main/src/Query/ProxyQueryInterface.php):

```php
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Query\ResultSetInterface;

class ArrayProxyQuery implements ProxyQueryInterface
{
    public function __construct(
        private array $data,
    ) {
    }
    
    public function sort(SortingData $sortingData): void
    {
    }

    public function paginate(PaginationData $paginationData): void
    {
    }

    public function getResult(): ResultSetInterface
    {
    }
}
```

<div class="tip custom-block" style="padding-top: 8px;">

The recommended namespace for the proxy queries is `App\DataTable\Query`.

</div>

Now you can use the custom proxy query when creating the data tables:

```php
use App\DataTable\Type\ProductDataTableType;
use App\DataTable\Query\ArrayProxyQuery;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function index()
    {
        // Note: the products are an instance of ArrayProxyQuery 
        $products = new ArrayProxyQuery([
            new Product(name: 'Product #1'),
            new Product(name: 'Product #2'),
            new Product(name: 'Product #3'),
        ]);
        
        $dataTable = $this->createDataTable(ProductDataTableType::class, $products); 
    }
}
```

### Creating proxy query factory

Each proxy query should have a factory, so the bundle can handle passing the raw data like so:

```php
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function index()
    {
        // Note: products are just a simple array, ArrayProxyQuery is not required
        $products = [
            new Product(name: 'Product #1'),
            new Product(name: 'Product #2'),
            new Product(name: 'Product #3'),
        ];
        
        $dataTable = $this->createDataTable(ProductDataTableType::class, $products);
    }
}
```

The bundle asks each registered proxy query factory whether it `supports()` the data,
and calls `create()` on the first one that does. If you pass a proxy query as data, it skips the factories.
If no factory supports the data, the bundle throws an [UnexpectedTypeException](https://github.com/Kreyu/data-table-bundle/blob/main/src/Exception/UnexpectedTypeException.php):

> Expected argument of type Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface, stdClass given

To create a proxy query factory, create a class that implements the [ProxyQueryFactoryInterface](https://github.com/Kreyu/data-table-bundle/blob/main/src/Query/ProxyQueryFactoryInterface.php):

```php
use App\DataTable\Query\ArrayProxyQuery;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 10)]
class ArrayProxyQueryFactory implements ProxyQueryFactoryInterface
{
    public function supports(mixed $data): bool
    {
        return is_array($data);
    }

    public function create(mixed $data): ProxyQueryInterface
    {
        return new ArrayProxyQuery($data);
    }
}
```

<div class="tip custom-block" style="padding-top: 8px;">

The recommended namespace for the proxy query factories is `App\DataTable\Query`.

</div>

Proxy query factories must be registered as services and tagged with the `kreyu_data_table.proxy_query.factory` tag.
If you're using the [default services.yaml configuration](https://symfony.com/doc/current/service_container.html#service-container-services-load-example),
this is already done for you, thanks to [autoconfiguration](https://symfony.com/doc/current/service_container.html#services-autoconfigure).

**Factories with a higher priority are asked first.** Built-in factories for arrays and Doctrine ORM query builders have priority 0.
The bundle already turns arrays into its own `ArrayProxyQuery`, so the factory above needs a priority above 0 to win.

- With autoconfiguration, `#[AsTaggedItem(priority: 10)]` sets the priority.
- Tagged by hand → set it on the tag: `{ name: kreyu_data_table.proxy_query.factory, priority: 10 }`.

## Registering event listeners

**Each data table has its own event dispatcher.** Add listeners in `buildDataTable()`:

::: code-group
```php [For one data table type]
use App\DataTable\EventListener\DataTableFiltrationListener;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(DataTableEvents::PRE_FILTER, new DataTableFiltrationListener());
    }
}
```

```php [For every data table]
use App\DataTable\EventListener\DataTableFiltrationListener;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Extension\AbstractDataTableTypeExtension;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;

class DataTableFiltrationExtension extends AbstractDataTableTypeExtension
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(DataTableEvents::PRE_FILTER, new DataTableFiltrationListener());
    }

    public static function getExtendedTypes(): iterable
    {
        return [DataTableType::class];
    }
}
```
:::

With the [default services.yaml configuration](https://symfony.com/doc/current/service_container.html#service-container-services-load-example), the type extension is registered automatically.

One class for several events → implement `EventSubscriberInterface` and call `$builder->addEventSubscriber(new DataTableSubscriber())`.

### Listeners with dependencies

Listeners that need services are services themselves. Inject it into the data table type and pass it to `addEventListener()`:

::: code-group
```php [Listener]
namespace App\DataTable\EventListener;

use Kreyu\Bundle\DataTableBundle\Event\DataTableFiltrationEvent;
use Psr\Log\LoggerInterface;

class FiltrationLogListener
{
    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(DataTableFiltrationEvent $event): void
    {
        $this->logger->info('Data table {name} was filtered.', [
            'name' => $event->getDataTable()->getName(),
        ]);
    }
}
```

```php [Data table type]
use App\DataTable\EventListener\FiltrationLogListener;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ProductDataTableType extends AbstractDataTableType
{
    public function __construct(
        private FiltrationLogListener $filtrationLogListener,
    ) {
    }

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(DataTableEvents::POST_FILTER, $this->filtrationLogListener);
    }
}
```
:::

With the [default services.yaml configuration](https://symfony.com/doc/current/service_container.html#service-container-services-load-example), both classes are autowired. Subscribers work the same way: inject it and pass it to `addEventSubscriber()`.

::: warning
`#[AsEventListener]` and listeners on Symfony's global event dispatcher don't receive data table events.
:::

## Type extensions

### Changing the export view

**Override `buildExportView()` to change what an export writes.** It runs after the type's own `buildExportView()`, the same way `buildView()` runs for the HTML view.
This extension writes every export header in upper case:

```php
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Extension\AbstractDataTableTypeExtension;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;

class UppercaseExportHeaderExtension extends AbstractDataTableTypeExtension
{
    public function buildExportView(DataTableView $view, DataTableInterface $dataTable, array $options): void
    {
        foreach ($view->headerRow->children as $columnHeaderView) {
            $columnHeaderView->vars['label'] = mb_strtoupper($columnHeaderView->vars['label']);
        }
    }

    public static function getExtendedTypes(): iterable
    {
        return [DataTableType::class];
    }
}
```

### Filter type extensions

The bundle never calls `apply()` on a filter type extension, so code in it doesn't run. The method is deprecated.
To change how a filter changes the query, do one of these in `buildFilter()`:

- Replace the query logic → `$builder->setHandler()` with your own `FilterHandlerInterface`.
- Run code before or after the query logic → listen to `FilterEvents::PRE_HANDLE` or `FilterEvents::POST_HANDLE`.

```php
use Kreyu\Bundle\DataTableBundle\Filter\Event\PreHandleEvent;
use Kreyu\Bundle\DataTableBundle\Filter\Event\FilterEvents;
use Kreyu\Bundle\DataTableBundle\Filter\Extension\AbstractFilterTypeExtension;
use Kreyu\Bundle\DataTableBundle\Filter\FilterBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterType;

class TrimFilterValueExtension extends AbstractFilterTypeExtension
{
    public function buildFilter(FilterBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(FilterEvents::PRE_HANDLE, function (PreHandleEvent $event): void {
            $data = $event->getData();

            if (is_string($data->getValue())) {
                $data->setValue(trim($data->getValue()));
            }
        });
    }

    public static function getExtendedTypes(): iterable
    {
        return [FilterType::class];
    }
}
```

::: tip
`PreHandleEvent::setData()` replaces the filter data the handler receives.
:::

## Replacing Doctrine ORM collaborators

**Alias or decorate one of these interfaces to change how Doctrine ORM queries and filters work.** The bundle uses them for every query it creates from a query builder and for every Doctrine ORM filter.

| Interface | Default class | What it does |
|---|---|---|
| `Paginator\PaginatorFactoryInterface` | `PaginatorFactory` | Creates the paginator that loads a page |
| `Query\AliasResolverInterface` | `AliasResolver` | Turns a sort path into a DQL alias |
| `Query\DoctrineOrmResultSetFactoryInterface` | `DoctrineOrmResultSetFactory` | Turns the paginator into the result set |
| `Filter\ExpressionFactory\ExpressionFactoryInterface` | `ExpressionFactory` | Builds the filter's `WHERE` expression |
| `Filter\ParameterFactory\ParameterFactoryInterface` | `ParameterFactory` | Builds the filter's query parameters |

All of them are in the `Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm` namespace.

::: code-group
```php [Decorate]
namespace App\DataTable\Doctrine;

use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

#[AsDecorator(PaginatorFactoryInterface::class)]
class ResultCachePaginatorFactory implements PaginatorFactoryInterface
{
    public function __construct(
        #[AutowireDecorated]
        private PaginatorFactoryInterface $inner,
    ) {
    }

    public function create(QueryBuilder $queryBuilder, Query $query, array $hints = []): OffsetPaginator
    {
        $query->enableResultCache(60);

        return $this->inner->create($queryBuilder, $query, $hints);
    }
}
```

```yaml [Replace (services.yaml)]
services:
  Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactoryInterface:
    alias: App\DataTable\Doctrine\CustomPaginatorFactory
```
:::

To replace the whole filter handler, decorate the `kreyu_data_table.doctrine_orm.filter.handler` service.

::: tip
If you create a `DoctrineOrmProxyQuery` yourself with `new`, it keeps the default classes. Pass your services to `setPaginatorFactory()`, `setAliasResolver()` and `setResultSetFactory()`.
:::
