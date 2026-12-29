# Data sources

**Pass a Doctrine ORM query builder, an array or a closure to `createDataTable()`.** The bundle wraps each of them in a proxy query for you.
A closure reads rows from anywhere: a repository method, an HTTP API or a search engine.

Proxy queries sit between the table and its data source. The table tells the proxy query how to sort and which page to load, filters add their conditions, and `getResult()` loads the rows.

[[toc]]

## Built-in proxy queries

| Data you pass               | Proxy query             | Sorting and pagination | Filters                                                                                 |
|-----------------------------|-------------------------|------------------------|-----------------------------------------------------------------------------------------|
| Doctrine ORM `QueryBuilder` | `DoctrineOrmProxyQuery` | In the database        | [Doctrine ORM filter types](../../reference/types/filter.md)                            |
| `array`                     | `ArrayProxyQuery`       | In memory              | None built in. See [Using array as data source](../usage.md#using-array-as-data-source). |
| `\Closure`                  | `CallbackProxyQuery`    | In your closure        | [`FilterType`](../../reference/types/filter/filter.md) and [`SearchFilterType`](../../reference/types/filter/search.md). See [Passing a closure](#passing-a-closure). |

`DoctrineOrmProxyQuery` passes unknown method calls to its query builder, so `$dataTable->getQuery()->andWhere('product.active = true')` works. `getQueryBuilder()` returns the query builder itself.
To change how it loads the rows, call:

- `setHint()` to add a Doctrine query hint. See [The N+1 problems](../troubleshooting.md#the-n-1-problems).
- `setHydrationMode()` to load arrays instead of entities. See [Export DTOs or arrays](exporting.md#export-dtos-or-arrays).
- `setBatchSize()` to change how many rows load at once when the table loads every row, 5000 by default. See [Clear the EntityManager between batches](exporting.md#clear-the-entitymanager-between-batches).

## Passing a closure

**If a method of your own should load the rows, pass it as a closure.** The table calls it with a [`ListQuery`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Query/ListQuery.php), which holds the search, filters, sorting and page the user chose:

```php
// src/Controller/UserController.php
$dataTable = $this->createDataTable(UserDataTableType::class, $this->users->findPage(...));
```

Return the rows of the page and the number of rows on all pages:

```php
// src/Repository/UserRepository.php
namespace App\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Kreyu\Bundle\DataTableBundle\Query\ListQuery;
use Kreyu\Bundle\DataTableBundle\Query\ResultSet;

class UserRepository extends ServiceEntityRepository
{
    public function findPage(ListQuery $query): ResultSet
    {
        $queryBuilder = $this->createQueryBuilder('user')
            ->setFirstResult($query->getOffset())
            ->setMaxResults($query->getLimit())
        ;

        if ($query->getSearch() !== '') {
            $queryBuilder
                ->andWhere('user.name LIKE :search')
                ->setParameter('search', '%'.$query->getSearch().'%')
            ;
        }

        if ($query->getFilter('state') !== null) {
            $queryBuilder
                ->andWhere('user.state = :state')
                ->setParameter('state', $query->getFilter('state'))
            ;
        }

        foreach ($query->getSorting() as $field => $direction) {
            $queryBuilder->addOrderBy($field, $direction);
        }

        $paginator = new Paginator($queryBuilder);

        return ResultSet::fromArray([...$paginator], count($paginator));
    }
}
```

In the data table type, add filters with the base [`FilterType`](../../reference/types/filter/filter.md) and any form type. Their values go to your method, so they need no filter handler. [`SearchFilterType`](../../reference/types/filter/search.md) adds the search box:

```php
// src/DataTable/Type/UserDataTableType.php
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\SearchFilterType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;

$builder
    ->addColumn('name', TextColumnType::class, ['sort' => 'user.name'])
    ->addFilter('search', SearchFilterType::class)
    ->addFilter('state', FilterType::class, [
        'form_type' => EnumType::class,
        'form_options' => ['class' => UserState::class],
    ])
;
```

`ListQuery` has these methods:

| Method                 | Returns                                                                                        |
|------------------------|------------------------------------------------------------------------------------------------|
| `getSearch()`          | Text from the search box, or `''`                                                              |
| `getFilter($name)`     | Value of a filter, or `null` when it isn't set                                                 |
| `getFilterData($name)` | Value with the operator the user selected, for filters with `operator_selectable`              |
| `getSorting()`         | Directions (`'asc'` or `'desc'`) by field. The field is the column's `sort` option, or the column name for `'sort' => true`, never text from the URL. |
| `getLimit()`           | Rows per page. `null` → return every row, as "Export all pages" does.                          |
| `getOffset()`          | Rows to skip                                                                                   |
| `getPage()`            | Page number, from 1                                                                            |

The method doesn't have to use Doctrine. This one reads orders from an HTTP API:

```php
public function findPage(ListQuery $query): ResultSet
{
    $response = $this->httpClient->request('GET', 'https://api.example.com/orders', [
        'query' => [
            'q' => $query->getSearch(),
            'status' => $query->getFilter('status'),
            'page' => $query->getPage(),
            'limit' => $query->getLimit(),
        ],
    ]);

    $page = $response->toArray();

    return ResultSet::fromArray($page['items'], $page['total']);
}
```

If the method needs more arguments, wrap the call in an arrow function:

```php
$findPage = fn (ListQuery $query): ResultSet => $this->orders->findPage($query, $customer);

$dataTable = $this->createDataTable(OrderDataTableType::class, $findPage);
```

The type can return the closure from [`createDefaultQuery()`](../usage.md#default-query) too.

Write your own proxy query instead if you need [cursor pagination](#cursor-pagination) or a [selection scope](#selection-scope).

## How the table calls a proxy query

Your proxy query implements [`ProxyQueryInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Query/ProxyQueryInterface.php):

```php
namespace Kreyu\Bundle\DataTableBundle\Query;

use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;

interface ProxyQueryInterface
{
    public function sort(SortingData $sortingData): void;

    public function paginate(PaginationData $paginationData): void;

    public function getResult(): ResultSetInterface;
}
```

- `sort()` gets the columns to sort by.
- `paginate()` gets the page to load.
- Filters get the proxy query in their [filter handler](../components/filters.md#creating-filter-handler) and add their conditions to it.
- `getResult()` loads the rows. The table calls it once, when it needs the rows or the page count, and again only after sorting, filtering or paging changes.

**Send the request in `getResult()` only.** The table calls `sort()`, `paginate()` and the filters in no fixed order, sometimes more than once. Keep the latest values in properties until `getResult()` runs.

The table also clones your proxy query:

- Every filtering starts from a clone of the unfiltered proxy query, so conditions from an earlier filtering don't stay.
- `sort()` and `paginate()` reach both the filtered query and the unfiltered one.
- Exports run on a clone. "Export all pages" calls `paginate()` with no page size.

The table takes that unfiltered clone when it filters for the first time. Changes you make to `$dataTable->getQuery()` before it, for example in a `PRE_INITIALIZE` listener, stay in every filtering.

::: warning Changes made after the first filtering are lost
The next `filter()` call starts again from the unfiltered clone. If you need to change the query later, do it in a [`PRE_FILTER`](filtering.md#events) listener, which runs on every filtering:

```php
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Event\DataTableFiltrationEvent;

$builder->addEventListener(DataTableEvents::PRE_FILTER, function (DataTableFiltrationEvent $event): void {
    $event->getDataTable()->getQuery()->andWhere('product.published = true');
});
```
:::

PHP's `clone` copies arrays and scalars, but shares objects. If your proxy query holds an object it changes, such as a query builder, clone it in `__clone()`.

### Sorting

`$sortingData->getColumns()` lists the columns to sort by, in order. Each one is a `SortingColumnData`:

| Method                | Returns                                                                                          |
|-----------------------|--------------------------------------------------------------------------------------------------|
| `getPropertyPath()`   | Field to sort by: the column's `sort` option, or the column name for `'sort' => true`. Cast it to string. |
| `getDirectionValue()` | `'asc'`, `'desc'` or `'none'`. Skip `'none'`.                                                    |
| `getName()`           | Column name                                                                                      |

With a [`group_by`](grouping.md) path, the first column sorts by that path.

### Pagination

`PaginationData` holds the page to load:

| Method             | Returns                                                                                               |
|--------------------|-------------------------------------------------------------------------------------------------------|
| `getPage()`        | Page number, from 1                                                                                   |
| `getPerPage()`     | Rows per page. `null` → load every row, as "Export all pages" does.                                   |
| `getOffset()`      | Rows to skip: `perPage × (page − 1)`, `0` when `getPerPage()` is `null`                               |
| `getCursor()`      | Cursor of the previous or next link the user followed. `null` → load by page number. See [Cursor pagination](#cursor-pagination). |
| `getKeyset()`      | Table's [`keyset`](pagination.md#keyset-pagination) option: `false`, `true` or a list of fields       |
| `isWithoutCount()` | `true` when the table sets both `keyset` and `keyset_without_count`. Skip counting the rows then.     |

### Result

`getResult()` returns a `ResultSetInterface`. Build a [`ResultSet`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Query/ResultSet.php):

```php
use Kreyu\Bundle\DataTableBundle\Query\ResultSet;

return new ResultSet(
    iterator: new \ArrayIterator($rows),
    currentPageItemCount: count($rows),
    totalItemCount: $total,
);
```

| Argument                       | Meaning                                                                                          |
|--------------------------------|--------------------------------------------------------------------------------------------------|
| `iterator`                     | Rows of the current page                                                                         |
| `currentPageItemCount`         | Rows on this page. Without it, pagination throws a `RuntimeException`.                           |
| `totalItemCount`               | Rows on all pages. Left out → equals `currentPageItemCount`, so the table shows one page.        |
| `nextCursor`, `previousCursor` | Cursors for the next and previous links. See [Cursor pagination](#cursor-pagination).            |
| `hasNextPage`                  | Whether another page follows. Required when you skip the count.                                  |
| `batches`                      | Rows grouped by the request that loaded them, keyed like `iterator`. Left out → the page is one batch. The table fires [`PRE_BATCH` and `POST_BATCH`](exporting.md#clear-the-entitymanager-between-batches) around each. |

If the rows are in an array, `ResultSet::fromArray($rows, $total)` does the same.

## Writing a proxy query for an HTTP API

[Passing a closure](#passing-a-closure) is shorter. A proxy query of your own suits sources that many tables share, each with its own filter types.

This example lists posts from [JSONPlaceholder](https://jsonplaceholder.typicode.com/guide/). Its API takes:

- `_sort=title,id&_order=desc,asc` → sorting
- `_page=2&_limit=25` → pagination, with the total in the `X-Total-Count` response header
- `userId=1` → filter by any field
- `q=dolorem` → full-text search

The proxy query collects these parameters and sends one request in `getResult()`.

1. Create a class for the rows. Columns read them with the property accessor, so give them public properties or getters:

    ```php
    // src/DataTable/Query/Post.php
    namespace App\DataTable\Query;

    final class Post
    {
        public function __construct(
            public readonly int $id,
            public readonly int $userId,
            public readonly string $title,
            public readonly string $body,
        ) {
        }
    }
    ```

2. Write the proxy query. `filterBy()` and `search()` are your own methods; the filter and the search handler below call them:

    ```php
    // src/DataTable/Query/PostProxyQuery.php
    namespace App\DataTable\Query;

    use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
    use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
    use Kreyu\Bundle\DataTableBundle\Query\ResultSet;
    use Kreyu\Bundle\DataTableBundle\Query\ResultSetInterface;
    use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
    use Symfony\Contracts\HttpClient\HttpClientInterface;

    class PostProxyQuery implements ProxyQueryInterface
    {
        private const URL = 'https://jsonplaceholder.typicode.com/posts';

        private array $sortParameters = [];

        private array $paginationParameters = [];

        private array $filterParameters = [];

        public function __construct(
            private HttpClientInterface $httpClient,
        ) {
        }

        public function sort(SortingData $sortingData): void
        {
            $fields = [];
            $orders = [];

            foreach ($sortingData->getColumns() as $column) {
                $direction = $column->getDirectionValue();

                if ($direction === 'none') {
                    continue;
                }

                $fields[] = (string) $column->getPropertyPath();
                $orders[] = $direction;
            }

            $this->sortParameters = $fields === [] ? [] : [
                '_sort' => implode(',', $fields),
                '_order' => implode(',', $orders),
            ];
        }

        public function paginate(PaginationData $paginationData): void
        {
            $perPage = $paginationData->getPerPage();

            $this->paginationParameters = $perPage === null ? [] : [
                '_page' => $paginationData->getPage(),
                '_limit' => $perPage,
            ];
        }

        public function filterBy(string $field, string $value): void
        {
            $this->filterParameters[$field] = $value;
        }

        public function search(string $search): void
        {
            $this->filterParameters['q'] = $search;
        }

        public function getResult(): ResultSetInterface
        {
            $response = $this->httpClient->request('GET', self::URL, [
                'query' => $this->filterParameters + $this->sortParameters + $this->paginationParameters,
            ]);

            $posts = array_map(
                static fn (array $post): Post => new Post($post['id'], $post['userId'], $post['title'], $post['body']),
                $response->toArray(),
            );

            $totalItemCount = $response->getHeaders()['x-total-count'][0] ?? count($posts);

            return new ResultSet(
                iterator: new \ArrayIterator($posts),
                currentPageItemCount: count($posts),
                totalItemCount: (int) $totalItemCount,
            );
        }
    }
    ```

    The API sends `X-Total-Count` only for paged requests, so "Export all pages" counts the rows it got.

3. Write a filter type whose handler passes its value to the proxy query. It filters by the filter name, or by its `query_path` option:

    ```php
    // src/DataTable/Filter/Type/ApiFilterType.php
    namespace App\DataTable\Filter\Type;

    use App\DataTable\Query\PostProxyQuery;
    use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
    use Kreyu\Bundle\DataTableBundle\Filter\FilterBuilderInterface;
    use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
    use Kreyu\Bundle\DataTableBundle\Filter\FilterHandlerInterface;
    use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
    use Kreyu\Bundle\DataTableBundle\Filter\Type\AbstractFilterType;
    use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;

    class ApiFilterType extends AbstractFilterType implements FilterHandlerInterface
    {
        public function buildFilter(FilterBuilderInterface $builder, array $options): void
        {
            $builder->setHandler($this);
        }

        public function handle(ProxyQueryInterface $query, FilterData $data, FilterInterface $filter): void
        {
            if (!$query instanceof PostProxyQuery) {
                throw new UnexpectedTypeException($query, PostProxyQuery::class);
            }

            $query->filterBy($filter->getQueryPath(), (string) $data->getValue());
        }
    }
    ```

    The handler runs only for filters the user filled in. For a one-off filter, [`CallbackFilterType`](../../reference/types/filter/callback.md) works too.

4. Create the proxy query in the data table type, and pass the search to it with a [search handler](filtering.md#searching):

    ```php
    // src/DataTable/Type/PostDataTableType.php
    namespace App\DataTable\Type;

    use App\DataTable\Filter\Type\ApiFilterType;
    use App\DataTable\Query\PostProxyQuery;
    use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
    use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
    use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
    use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
    use Symfony\Contracts\HttpClient\HttpClientInterface;

    class PostDataTableType extends AbstractDataTableType
    {
        public function __construct(
            private HttpClientInterface $httpClient,
        ) {
        }

        public function createDefaultQuery(array $options): mixed
        {
            return new PostProxyQuery($this->httpClient);
        }

        public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
        {
            $builder
                ->addColumn('id', NumberColumnType::class, ['sort' => true])
                ->addColumn('title', TextColumnType::class, ['sort' => true])
                ->addColumn('userId', NumberColumnType::class, ['label' => 'Author ID'])
                ->addFilter('userId', ApiFilterType::class, ['label' => 'Author ID'])
                ->setSearchHandler(static function (PostProxyQuery $query, string $search): void {
                    $query->search($search);
                })
            ;
        }
    }
    ```

5. Render the table as usual:

    ```php
    // src/Controller/PostController.php
    namespace App\Controller;

    use App\DataTable\Type\PostDataTableType;
    use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
    use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\Response;
    use Symfony\Component\Routing\Attribute\Route;

    class PostController extends AbstractController
    {
        use DataTableFactoryAwareTrait;

        #[Route('/posts')]
        public function index(Request $request): Response
        {
            $dataTable = $this->createDataTable(PostDataTableType::class);
            $dataTable->handleRequest($request);

            return $this->render('post/index.html.twig', [
                'posts' => $dataTable->createView(),
            ]);
        }
    }
    ```

Filtering by author 1, searching "dolorem" and sorting by title then sends one request:

```
GET https://jsonplaceholder.typicode.com/posts?userId=1&q=dolorem&_sort=title&_order=asc&_page=1&_limit=25
```

### Cursor pagination

**If your API pages by cursor, return `nextCursor` and `previousCursor` from `getResult()`.** The bundle puts them on the next and previous links and [signs them](pagination.md#signed-cursor-links). When the user follows one, `getCursor()` returns it:

```php
public function paginate(PaginationData $paginationData): void
{
    $this->cursor = $paginationData->getCursor();
    $this->page = $paginationData->getPage();
    $this->limit = $paginationData->getPerPage();
}

public function getResult(): ResultSetInterface
{
    // your API request: the page after $this->cursor, or page $this->page when the cursor is null
    $page = $this->requestPage();

    return new ResultSet(
        iterator: new \ArrayIterator($page['items']),
        currentPageItemCount: count($page['items']),
        totalItemCount: $page['total'],
        nextCursor: $page['next_cursor'],
        previousCursor: $page['previous_cursor'],
    );
}
```

Page number links, previous links to page 1, edited links and links older than 1 day come without a cursor. Load those by page number.

**To skip the count, set `keyset` and `keyset_without_count` on the table.** `isWithoutCount()` then returns `true`. Return `hasNextPage` and leave `totalItemCount` out; the footer shows first, previous and next links, without page numbers. Without `hasNextPage`, the table still needs the total.

### Selection scope

**If one page can show different sets of rows, implement `SelectionScopeProviderInterface`.** Rows [selected](../components/actions.md#selecting-rows-across-pages) in one set then never mix with those of another. Return a text that names the set, without filters, sorting and paging:

```php
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Query\SelectionScopeProviderInterface;

class PostProxyQuery implements ProxyQueryInterface, SelectionScopeProviderInterface
{
    public function getSelectionScope(): string
    {
        return 'user-'.$this->userId;
    }

    // ...
}
```

`DoctrineOrmProxyQuery` implements it with the DQL, its parameters and the enabled SQL filters.

## Passing raw data to `createDataTable()`

**Write a proxy query factory to let controllers pass raw data instead of a proxy query.** The bundle asks each factory whether it `supports()` the data, and calls `create()` on the first one that does.
If you pass a proxy query, the bundle skips the factories. If no factory supports the data, it throws an [`UnexpectedTypeException`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Exception/UnexpectedTypeException.php):

> Expected argument of type Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface, stdClass given

This factory replaces the bundle's `ArrayProxyQuery` with your own for every array:

```php
// src/DataTable/Query/ArrayProxyQueryFactory.php
namespace App\DataTable\Query;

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

Controllers then pass the array:

```php
$dataTable = $this->createDataTable(ProductDataTableType::class, $products);
```

With the [default services.yaml configuration](https://symfony.com/doc/current/service_container.html#service-container-services-load-example), [autoconfiguration](https://symfony.com/doc/current/service_container.html#services-autoconfigure) tags the factory with `kreyu_data_table.proxy_query.factory`.

**Factories with a higher priority are asked first.** Built-in factories for arrays and Doctrine ORM query builders have priority 0, so the factory above needs a priority above 0 to win. The factory for closures has priority -10, so your own factory for closures wins without one.

- With autoconfiguration, `#[AsTaggedItem(priority: 10)]` sets the priority.
- Tagged by hand → set it on the tag: `{ name: kreyu_data_table.proxy_query.factory, priority: 10 }`.

::: tip
Data tables that always read the same source don't need a factory. Return the proxy query from the type's [`createDefaultQuery()`](../usage.md#default-query), as `PostDataTableType` does.
:::
