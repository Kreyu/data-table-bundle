<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Column;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnSortUrlGenerator;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\HeaderRowView;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGenerator;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class ColumnSortUrlGeneratorTest extends TestCase
{
    private const ROUTE_NAME = 'users_index';
    private const CATEGORY_ROUTE_NAME = 'categories_show';
    private const DATA_TABLE_NAME = 'users';
    private const PAGE_PARAMETER_NAME = 'page_'.self::DATA_TABLE_NAME;
    private const SORT_PARAMETER_NAME = 'sort_'.self::DATA_TABLE_NAME;
    private const CURSOR_PARAMETER_NAME = 'cursor_'.self::DATA_TABLE_NAME;

    private Request $request;
    private RequestStack $requestStack;
    private UrlGenerator $urlGenerator;

    protected function setUp(): void
    {
        $this->request = new Request();
        $this->request->attributes->set('_route', self::ROUTE_NAME);

        $this->requestStack = new RequestStack();
        $this->requestStack->push($this->request);

        $routes = new RouteCollection();
        $routes->add(self::ROUTE_NAME, new Route('/users'));
        $routes->add(self::CATEGORY_ROUTE_NAME, new Route('/categories/{id}', ['tab' => 'products']));

        $this->urlGenerator = new UrlGenerator($routes, new RequestContext());
    }

    public function testItPreservesRouteParams()
    {
        $this->openCategoryPage();

        $this->assertSame('/categories/1', $this->generate());
    }

    public function testItKeepsThePathWhenQueryParamsShareRouteParamNames(): void
    {
        $this->openCategoryPage();
        $this->request->query->add([
            'id' => '5',
            '_locale' => 'xx',
            '_query' => '1',
            '_fragment' => ['x'],
            'tab' => 'reviews',
            '7' => 'a',
        ]);

        $this->assertSame('/categories/1?id=5&_locale=xx&_query=1&tab=reviews&7=a', $this->generate());
    }

    public function testItPreservesQueryParams()
    {
        $this->request->query->set('action', 'list');

        $this->assertSame('/users?action=list', $this->generate());
    }

    public function testItPreservesDataTableUrlQueryParameters()
    {
        $url = $this->generate($this->createDataTableView(['foo' => 'bar']));

        $this->assertSame('/users?foo=bar', $url);
    }

    public function testItRemovesOtherSortParameters()
    {
        $url = $this->generate(
            $this->createDataTableView([
                self::SORT_PARAMETER_NAME => [
                    'middleName' => 'asc',
                    'lastName' => 'desc',
                ],
            ]),
            $this->createColumnHeaderView($this->createDataTableView(), 'firstName', null),
        );

        $this->assertSame('/users?sort_users[firstName]=asc', $url);
    }

    public function testItGeneratesWithOppositeDirectionsWhenSortingNotClearable(): void
    {
        $dataTableView = $this->createDataTableView();
        $dataTableView->vars['sorting_clearable'] = false;

        $url = $this->generate(
            $dataTableView,
            $this->createColumnHeaderView($dataTableView, 'firstName', null),
            $this->createColumnHeaderView($dataTableView, 'middleName', 'asc'),
            $this->createColumnHeaderView($dataTableView, 'lastName', 'desc'),
        );

        $this->assertSame(
            '/users?sort_users[firstName]=asc&sort_users[middleName]=desc&sort_users[lastName]=asc',
            $url,
        );
    }

    #[TestWith([true])]
    #[TestWith([null])] // Tests behavior when sorting_clearable is somehow null or not set (should default to true)
    public function testItCyclesBetweenAscDescNoneWhenSortingClearable(?bool $sortingClearable): void
    {
        $dataTableView = $this->createDataTableView();
        $dataTableView->vars['sorting_clearable'] = $sortingClearable;

        $url = $this->generate(
            $dataTableView,
            $this->createColumnHeaderView($dataTableView, 'firstName', null),
            $this->createColumnHeaderView($dataTableView, 'middleName', 'asc'),
            $this->createColumnHeaderView($dataTableView, 'lastName', 'desc'),
        );

        $this->assertSame(
            '/users?sort_users[firstName]=asc&sort_users[middleName]=desc&sort_users[lastName]=none',
            $url,
        );
    }

    public function testItOverridesCurrentPageNumberToFirst()
    {
        $this->request->query->set(self::PAGE_PARAMETER_NAME, 3);

        $dataTableView = $this->createDataTableView([self::PAGE_PARAMETER_NAME => 2]);
        $dataTableView->vars['pagination_enabled'] = true;

        $this->assertSame('/users?page_users=1', $this->generate($dataTableView));
    }

    public function testItDropsCursorAndSignatureParameters(): void
    {
        $this->request->query->add([
            'action' => 'list',
            self::CURSOR_PARAMETER_NAME => 'cursor-after-page-1',
            PaginationUrlGenerator::SIGNATURE_HASH_PARAMETER => 'hash',
            PaginationUrlGenerator::SIGNATURE_EXPIRATION_PARAMETER => '1700000000',
        ]);

        $dataTableView = $this->createDataTableView();
        $dataTableView->vars['cursor_parameter_name'] = self::CURSOR_PARAMETER_NAME;

        $this->assertSame('/users?action=list', $this->generate($dataTableView));
    }

    public function testItMergesEverythingTogether(): void
    {
        $this->openCategoryPage();
        $this->request->query->set('action', 'list');

        $dataTableView = $this->createDataTableView(['foo' => 'bar']);
        $dataTableView->vars['sorting_clearable'] = true;
        $dataTableView->vars['pagination_enabled'] = true;

        $url = $this->generate(
            $dataTableView,
            $this->createColumnHeaderView($dataTableView, 'firstName', null),
            $this->createColumnHeaderView($dataTableView, 'middleName', 'asc'),
            $this->createColumnHeaderView($dataTableView, 'lastName', 'desc'),
        );

        $this->assertSame(
            '/categories/1?action=list&foo=bar'
            .'&sort_users[firstName]=asc&sort_users[middleName]=desc&sort_users[lastName]=none'
            .'&page_users=1',
            $url,
        );
    }

    private function openCategoryPage(): void
    {
        $this->request->attributes->set('_route', self::CATEGORY_ROUTE_NAME);
        $this->request->attributes->set('_route_params', ['id' => 1, 'tab' => 'products']);
    }

    private function generate(?DataTableView $dataTableView = null, ColumnHeaderView ...$columnHeaderViews): string
    {
        $dataTableView ??= $this->createDataTableView();

        $columnSortUrlGenerator = new ColumnSortUrlGenerator($this->requestStack, $this->urlGenerator);

        return urldecode($columnSortUrlGenerator->generate($dataTableView, ...$columnHeaderViews));
    }

    private function createDataTableView(array $urlQueryParameters = []): DataTableView
    {
        $dataTableView = new DataTableView();
        $dataTableView->vars['sort_parameter_name'] = self::SORT_PARAMETER_NAME;
        $dataTableView->vars['page_parameter_name'] = self::PAGE_PARAMETER_NAME;
        $dataTableView->vars['url_query_parameters'] = $urlQueryParameters;

        return $dataTableView;
    }

    private function createColumnHeaderView(
        DataTableView $dataTableView,
        string $name,
        ?string $direction,
    ): ColumnHeaderView {
        $columnHeaderView = new ColumnHeaderView(new HeaderRowView($dataTableView));
        $columnHeaderView->vars['name'] = $name;
        $columnHeaderView->vars['sort_direction'] = $direction;

        return $columnHeaderView;
    }
}
