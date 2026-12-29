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
which supports the [request object](https://github.com/symfony/http-foundation/blob/6.4/Request.php) common for the Symfony applications. It's the default request handler:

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
        $dataTable->setExportData(...);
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

## Labels

Columns, filters and actions without a `label` option get one from their name: `firstName` becomes `First name`.
To use translation keys or another format, write a label strategy.
`$context` tells you what the label is for: `LabelContext::Column`, `Filter` or `Action`.

```php
// src/DataTable/TranslationKeyLabelStrategy.php
use Kreyu\Bundle\DataTableBundle\Label\LabelContext;
use Kreyu\Bundle\DataTableBundle\Label\LabelStrategyInterface;

use function Symfony\Component\String\u;

class TranslationKeyLabelStrategy implements LabelStrategyInterface
{
    public function getLabel(string $name, LabelContext $context): string
    {
        // firstName column → data_table.column.first_name, firstName filter → data_table.filter.first_name
        return 'data_table.'.$context->value.'.'.u($name)->snake();
    }
}
```

**Set it for every table in the bundle defaults**, by service id:

::: code-group
```yaml [YAML]
# config/packages/kreyu_data_table.yaml
kreyu_data_table:
  defaults:
    label_strategy: App\DataTable\TranslationKeyLabelStrategy
```

```php [PHP]
<?php // config/packages/kreyu_data_table.php

use App\DataTable\TranslationKeyLabelStrategy;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'label_strategy' => TranslationKeyLabelStrategy::class,
        ],
    ]);
};
```
:::

Or for one table, with the `label_strategy` option:

```php
// src/DataTable/Type/ProductDataTableType.php
public function configureOptions(OptionsResolver $resolver): void
{
    $resolver->setDefault('label_strategy', new TranslationKeyLabelStrategy());
}
```

The labels are translated in the table's `translation_domain`, like labels you set yourself.
Exporter labels don't use the strategy.

## Proxy queries

**Write a proxy query to read rows from any source**, such as an HTTP API. Proxy queries connect a table to its data source; the bundle ships them for Doctrine ORM query builders and arrays.
See [Data sources](data-sources.md) for the contract, a complete HTTP API example and proxy query factories.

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

In a type with [typed rows](../usage.md#typing-rows), a listener's event carries the row type. Type the parameter with the event class as usual:

```php
/**
 * @extends AbstractDataTableType<Product>
 */
class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(DataTableEvents::POST_BATCH, function (DataTableBatchEvent $event): void {
            foreach ($event->getItems() as $product) {
                // $product is a Product
            }
        });
    }
}
```

Listeners added in a type extension or through `addEventSubscriber()` see `mixed` rows, since they serve many types.
PhpStorm doesn't carry the row type into a listener; add `/** @var Product $product */` in the loop, as shown in [Typing rows](../usage.md#typing-rows).

### Changing the query for every request

To change the query before anything else happens, listen to `DataTableEvents::PRE_INITIALIZE`. Two events surround the initialization, and each table dispatches them once:

| Event                              | When                                                                                          |
|------------------------------------|-----------------------------------------------------------------------------------------------|
| `DataTableEvents::PRE_INITIALIZE`  | Before the first filtering. Conditions you add to the query stay in every filtering.          |
| `DataTableEvents::POST_INITIALIZE` | The request's, saved and default filters, sorting, page and personalization are applied.      |

Both dispatch a [`DataTableEvent`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTableEvent.php):

```php
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;

$builder->addEventListener(DataTableEvents::PRE_INITIALIZE, function (DataTableEvent $event): void {
    $event->getDataTable()->getQuery()->andWhere('product.archivedAt IS NULL');
});
```

To read the filters, sorting or page in a listener, use `POST_INITIALIZE`. In `PRE_INITIALIZE`, they may not be set yet.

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
| `Query\AliasResolverInterface` | `AliasResolver` | Turns a sort or filter path into a DQL alias |
| `Query\DoctrineOrmResultSetFactoryInterface` | `DoctrineOrmResultSetFactory` | Turns the paginator into the result set |
| `Filter\ExpressionFactory\ExpressionFactoryInterface` | `ExpressionFactory` | Builds the filter's `WHERE` expression |
| `Filter\ParameterFactory\ParameterFactoryInterface` | `ParameterFactory` | Builds the filter's query parameters |

All of them are in the `Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm` namespace.

::: code-group
```php [Decorate]
namespace App\DataTable\Doctrine;

use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\CursorPaginator;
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

    public function createCursorPaginator(QueryBuilder $queryBuilder, Query $query, int $limit, array $hints = []): CursorPaginator
    {
        return $this->inner->createCursorPaginator($queryBuilder, $query, $limit, $hints);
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
