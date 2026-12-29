<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Pagination;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class PaginationUrlGeneratorTest extends TestCase
{
    private const ROUTE_NAME = 'users_index';
    private const CATEGORY_ROUTE_NAME = 'categories_show';
    private const DATA_TABLE_NAME = 'users';
    private const PAGE_PARAMETER_NAME = 'page_'.self::DATA_TABLE_NAME;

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
        $routes->add(self::CATEGORY_ROUTE_NAME, new Route('/categories/{id}'));

        $this->urlGenerator = new UrlGenerator($routes, new RequestContext());
    }

    public function testItPreservesRouteParams()
    {
        $this->openCategoryPage();

        $this->assertSame('/categories/1?page_users=1', $this->generate());
    }

    public function testItPreservesQueryParams()
    {
        $this->request->query->set('action', 'list');

        $this->assertSame('/users?action=list&page_users=1', $this->generate());
    }

    public function testItPreservesDataTableUrlQueryParameters()
    {
        $url = $this->generate($this->createDataTableView(['foo' => 'bar']));

        $this->assertSame('/users?foo=bar&page_users=1', $url);
    }

    public function testItIncludesGivenPage()
    {
        $this->request->query->set(self::PAGE_PARAMETER_NAME, 3);

        $url = $this->generate($this->createDataTableView([self::PAGE_PARAMETER_NAME => 2]), page: 5);

        $this->assertSame('/users?page_users=5', $url);
    }

    public function testItMergesEverythingTogether(): void
    {
        $this->openCategoryPage();
        $this->request->query->set('action', 'list');

        $url = $this->generate($this->createDataTableView(['foo' => 'bar']), page: 5);

        $this->assertSame('/categories/1?action=list&foo=bar&page_users=5', $url);
    }

    private function openCategoryPage(): void
    {
        $this->request->attributes->set('_route', self::CATEGORY_ROUTE_NAME);
        $this->request->attributes->set('_route_params', ['id' => 1]);
    }

    private function generate(?DataTableView $dataTableView = null, int $page = 1): string
    {
        $dataTableView ??= $this->createDataTableView();

        $paginationUrlGenerator = new PaginationUrlGenerator($this->requestStack, $this->urlGenerator);

        return urldecode($paginationUrlGenerator->generate($dataTableView, $page));
    }

    /**
     * @param array<string, mixed> $urlQueryParameters
     */
    private function createDataTableView(array $urlQueryParameters = []): DataTableView
    {
        $dataTableView = new DataTableView();
        $dataTableView->vars['page_parameter_name'] = self::PAGE_PARAMETER_NAME;
        $dataTableView->vars['url_query_parameters'] = $urlQueryParameters;

        return $dataTableView;
    }
}
