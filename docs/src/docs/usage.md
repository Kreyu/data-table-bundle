# Usage

[[toc]]

## Creating data tables

Data tables are defined using a _type classes_. Those classes implement [DataTableTypeInterface](https://github.com/Kreyu/data-table-bundle/blob/main/src/Type/DataTableTypeInterface.php), although, it is recommended to extend from the [AbstractDataTableType](https://github.com/Kreyu/data-table-bundle/blob/main/src/Type/AbstractDataTableType.php) class:

```php
namespace App\DataTable\Type;

use App\Entity\Product;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;

/**
 * @extends AbstractDataTableType<Product>
 */
class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        // Define column, filters, actions, exporters, etc...
    }
}
```

<div class="tip custom-block" style="padding-top: 8px;">

We recommend the `App\DataTable\Type\` namespace for data table type classes.

</div>

From here, you can add [columns](components/columns.md), [filters](components/filters.md), [actions](components/actions.md) and [exporters](components/exporters.md).

In most cases, the data tables are created in the controller, using the `createDataTable()` method from the `DataTableFactoryAwareTrait`.

```php
use App\Repository\ProductRepository;
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait; // [!code highlight]
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait; // [!code highlight]

    public function index(ProductRepository $productRepository)
    {
        $queryBuilder = $productRepository->createQueryBuilder('product');

        $dataTable = $this->createDataTable(ProductDataTableType::class, $queryBuilder);
    }
}
```

This method accepts _three_ arguments:

- `type` — with a fully qualified class name;
- `query` — the data, in most cases, an instance of Doctrine ORM query builder;
- `options` — defined by the data table type, used to configure the data table;

In above example, we're passing an instance of Doctrine ORM query builder as data, not results.
This allows the bundle to paginate the results, apply filtration, and more.

### Showing the same type twice

**Each data table has a name**, by default the snake cased class name without the `DataTableType` suffix, e.g. `product`.
The name is part of the query parameters (e.g. `page_product`) and of the element ids.
If one page shows two tables of the same type, give each one its own name with `createNamedDataTable()`:

```php
$activeProducts = $this->createNamedDataTable('active_products', ProductDataTableType::class, $activeQueryBuilder);
$archivedProducts = $this->createNamedDataTable('archived_products', ProductDataTableType::class, $archivedQueryBuilder);
```

### Building a data table without a type class

For a table you use only once, add its columns in the controller with `createDataTableBuilder()`:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;

$dataTable = $this->createDataTableBuilder($queryBuilder, ['title' => 'Products'])
    ->addColumn('id', TextColumnType::class)
    ->addColumn('name', TextColumnType::class)
    ->getDataTable();
```

This table is named `data_table`. To choose the name, use `createNamedDataTableBuilder('products', $queryBuilder)`.

## Typing rows

**Name the row class once, in the `@extends` line of your type.** PhpStorm, PHPStan, Psalm and Mago then know that every row is a `Product`:

```php
/**
 * @extends AbstractDataTableType<Product>
 */
class ProductDataTableType extends AbstractDataTableType
```

The row type reaches:

- `$builder->getQuery()` → `ProxyQueryInterface<Product>|null`
- [event listeners](features/extensibility.md#registering-event-listeners): `$event->getItems()` of a `DataTableBatchEvent` yields `Product`
- `$this->createDataTable(ProductDataTableType::class, $queryBuilder)` → `DataTableInterface<Product>`, and its `getItems()` yields `Product`
- `createView()->valueRows`: each row's `data` is `Product|null`; group header and footer rows hold `null`

Closures in options and in `setGroupBy()`, such as `formatter`, `route_params` or `group_by`, don't get the row type.
Type their parameter yourself: `fn (Product $product) => $product->getName()`.

Types without the `@extends` line have `mixed` rows.

::: tip PhpStorm
PhpStorm follows the row type through the builder, query results and `createView()` rows.
It loses it in `getItems()` and in a listener's event. Name the type on the loop variable there:

```php
foreach ($event->getItems() as $product) {
    /** @var Product $product */
}
```
:::

## Generating data tables

**Let [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html) write the type class.** Name an entity to start from its fields:

```shell
bin/console make:data-table ProductDataTableType Product
```

- Each field with a getter or public property gets a sortable column: text, number, boolean, date, date-time or enum.
- Text, number, boolean, date and date-time fields also get a Doctrine ORM filter. Enum fields don't.
- The class gets `@extends AbstractDataTableType<Product>`, so its [rows are typed](#typing-rows).
- The command asks for arguments you leave out. Leave the entity empty for a type without columns and filters.

The command lists the fields it skipped, such as associations, JSON fields and fields without a getter, and prints the controller code that renders the table.

## Default query

**Your data table type can provide its own query**, so the controller doesn't have to pass data.
Return it from `createDefaultQuery()`. It gets the resolved options, so the type's options can shape the query:

```php
use App\Repository\ProductRepository;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function __construct(
        private ProductRepository $productRepository,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('only_active', true)
            ->setAllowedTypes('only_active', 'bool')
        ;
    }

    public function createDefaultQuery(array $options): mixed
    {
        $queryBuilder = $this->productRepository->createQueryBuilder('product');

        if ($options['only_active']) {
            $queryBuilder->andWhere('product.active = true');
        }

        return $queryBuilder;
    }
}
```

```php
// Default query: active products only
$dataTable = $this->createDataTable(ProductDataTableType::class);

// Default query: all products
$dataTable = $this->createDataTable(ProductDataTableType::class, options: ['only_active' => false]);

// Your own query replaces the default one, createDefaultQuery() isn't called
$dataTable = $this->createDataTable(ProductDataTableType::class, $queryBuilder);
```

- Return anything you could pass as data: a query builder, an array, [a closure](features/data-sources.md#passing-a-closure) or a proxy query.
- Data passed to `createDataTable()` replaces the default query.
- Returning `null` falls back to the parent type's default query.

## Setting data table options

**Set an option on one table, on every table of a type, or on every table.**

::: code-group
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
                'translation_domain' => 'product',
            ],
        );
    }
}
```

```php [For data table type]
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'translation_domain' => 'product',
        ]);
    }
}
```

```php [For every data table]
namespace App\DataTable\Extension;

use Kreyu\Bundle\DataTableBundle\Extension\AbstractDataTableTypeExtension;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DefaultOptionsDataTableTypeExtension extends AbstractDataTableTypeExtension
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'translation_domain' => 'data_table',
        ]);
    }

    public static function getExtendedTypes(): iterable
    {
        return [DataTableType::class];
    }
}
```
:::

Every data table type that extends `AbstractDataTableType` has `DataTableType` as its parent, so an extension of `DataTableType` reaches all of them.
With the [default services.yaml configuration](https://symfony.com/doc/current/service_container.html#service-container-services-load-example), the extension is registered automatically.

Several options also have a [`defaults`](../reference/configuration.md#data-table-builder-defaults) entry in the bundle configuration, such as themes, pagination and persistence. Use the extension for options that don't, such as `translation_domain`.

When one option is set in several places, the later one wins:

1. `defaults` in the bundle configuration
2. Type extensions of `DataTableType`
3. Your type's `configureOptions()`
4. Options passed to `createDataTable()`

::: tip
The same works one level down: [column](components/columns.md#column-type-extensions) and [filter](components/filters.md#filter-type-extensions) type extensions change the defaults of column and filter types.
:::

## Handling the request

In order to be able to paginate, sort, filter, personalize or export the data table, call the `handleRequest()` method of the data table:

```php
use App\Repository\ProductRepository;
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function index(ProductRepository $productRepository) // [!code --]
    public function index(Request $request, ProductRepository $productRepository) // [!code ++]
    {
        $queryBuilder = $productRepository->createQueryBuilder('product');

        $dataTable = $this->createDataTable(ProductDataTableType::class, $queryBuilder);
        $dataTable->handleRequest($request); // [!code ++]
    }
}
```

This method calls the [request handler](./features/extensibility.md#request-handlers) to handle all the hard work.

## Rendering the data tables

In order to render the data table, create the data table view and pass it to the template:

```php
use App\Repository\ProductRepository;
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function index(Request $request, ProductRepository $productRepository)
    {
        $queryBuilder = $productRepository->createQueryBuilder('product');

        $dataTable = $this->createDataTable(ProductDataTableType::class, $queryBuilder);
        $dataTable->handleRequest($request);
        
        return $this->render('product/index.html.twig', [ // [!code ++]
            'products' => $dataTable->createView(), // [!code ++]
        ]); // [!code ++]
    }
}
```

:::tip Don't forget to call the `createView()` method!
This creates a `DataTableView` object, used to render the data table.
:::

Now, in the template, render the data table using the `data_table` function:

```twig
{# templates/product/index.html.twig #}

<div class="card">
    {{ data_table(products) }}
</div>
```

By default, the data table will look somewhat _ugly_, because we haven't configured the theme yet, so it renders the unstyled `base` markup - see [theming](features/theming.md) documentation section.

## Linking to a data table

To open a data table with preset filters from another place (e.g. a dashboard or an email), use `DataTableUrlGeneratorInterface::generateFiltered()`:

```php
use App\DataTable\Type\OrderDataTableType;
use App\Entity\Customer;
use App\Enum\OrderStatus;
use Kreyu\Bundle\DataTableBundle\Request\DataTableUrlGeneratorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

class CustomerController extends AbstractController
{
    public function show(Customer $customer, DataTableUrlGeneratorInterface $dataTableUrlGenerator): Response
    {
        $openOrdersUrl = $dataTableUrlGenerator->generateFiltered(OrderDataTableType::class, [
            'status' => OrderStatus::Open,
            'customer' => $customer,
        ], 'app_order_index');

        return $this->render('customer/show.html.twig', [
            'openOrdersUrl' => $openOrdersUrl,
        ]);
    }
}
```

The URL opens the first page with only these filters, without the current sorting and other filters.

Keys are filter names. Values are what the filter's form field returns: an enum for `EnumType`, an entity for `EntityType`, a date for `DateType` or a list for a field with `multiple`.
To set the operator of a filter with `operator_selectable`, pass `FilterData`:

```php
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;

$largeOrdersUrl = $dataTableUrlGenerator->generateFiltered(OrderDataTableType::class, [
    'total' => new FilterData(1000, Operator::GreaterThanEquals),
], 'app_order_index');
```

The third argument is the route that shows the table. Leave it out to use the current one.
The fourth argument adds route and query parameters. For absolute URLs, pass `UrlGeneratorInterface::ABSOLUTE_URL` as the fifth.

If the type has required options, or the table was created with `createNamedDataTable()`, pass the data table instead of the type. Its own filters don't change.

### Linking with sorting or a page

If the link also needs sorting or a page, set them on the table and pass it to `generate()`:

```php
use App\DataTable\Type\OrderDataTableType;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;

$dataTable = $this->createDataTable(OrderDataTableType::class, $queryBuilder);

// "false" keeps the sorting out of the user's saved one
$dataTable->sort(SortingData::fromArray(['createdAt' => 'desc']), false);

$newestOrdersUrl = $dataTableUrlGenerator->generate($dataTable, 'app_order_index');
```

The arguments after the table are the same: route, parameters and reference type.

To redirect back to the table after an action, see [Going back to the table](components/actions.md#going-back-to-the-table).

## Changing a built data table

If one page needs an extra column or action, add it to the data table that `createDataTable()` returns:

```php
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;

$dataTable = $this->createDataTable(ProductDataTableType::class, $queryBuilder);

$dataTable->addColumn('supplier', TextColumnType::class);
$dataTable->addRowAction('archive', ButtonActionType::class);
$dataTable->addBatchAction('export', ButtonActionType::class);
```

The column with row actions and the checkbox column follow these changes: the first row or batch action adds its column and removing the last one removes it.

::: tip Pass the type
Without a type, a built data table adds columns as `ColumnType` and actions as `ActionType`. The builder uses `TextColumnType` and `ButtonActionType` instead, so the same name can render differently.
:::

## Using array as data source

:::warning In most cases, using array as data source is used only for fast prototyping!
Remember that paginating an array is not memory efficient, as every item is already loaded into memory.
If your data comes from a database, pass an instance of Doctrine ORM query builder instead.
:::

In some cases, you might want to use an array as a data source. This can be achieved by simply passing an array as data to the data table factory method:

```php
use App\Entity\Product;
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function index()
    {
        $products = [
            new Product(id: 1, name: 'Product 1'),
            new Product(id: 2, name: 'Product 2'),
            new Product(id: 3, name: 'Product 3'),
        ];

        $dataTable = $this->createDataTable(ProductDataTableType::class, $products);
    }
}
```

If you already fetch one page of data, create the `ArrayProxyQuery` yourself and pass the total item count.
The array is then the current page. Paginating doesn't slice it, and the pagination controls count pages from the total:

```php
use App\Entity\Product;
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Query\ArrayProxyQuery;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function index()
    {
        $products = new ArrayProxyQuery(
            data: [
                new Product(id: 1, name: 'Product 1'),
                new Product(id: 2, name: 'Product 2'),
                new Product(id: 3, name: 'Product 3'),
            ], 
            totalItemCount: 25,
        );  
        
        $dataTable = $this->createDataTable(ProductDataTableType::class, $products);
        
        // With 3 items per page, the table shows 9 pages: the query counts 25 items in total,
        // and the array holds the current page only.
        $dataTable->paginate(new PaginationData(page: 1, perPage: 3));
    }
}
```

Sorting reorders the array in memory. With a total item count, that sorts the current page only.
Paginating slices the array, unless you passed a total item count.
However, **there are no built-in filters** for this proxy query, but you can implement 
your own filter types - see [creating filter types](components/filters#creating-filter-types).

To read rows from a repository method or another source, such as an HTTP API, [pass a closure](features/data-sources.md#passing-a-closure).

