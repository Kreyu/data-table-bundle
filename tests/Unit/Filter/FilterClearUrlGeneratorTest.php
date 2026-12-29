<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Filter;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Filter\FilterClearUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class FilterClearUrlGeneratorTest extends TestCase
{
    private const ROUTE_NAME = 'users_index';
    private const CATEGORY_ROUTE_NAME = 'categories_show';
    private const DATA_TABLE_NAME = 'users';
    private const PAGE_PARAMETER_NAME = 'page_'.self::DATA_TABLE_NAME;
    private const FILTRATION_PARAMETER_NAME = 'filter_'.self::DATA_TABLE_NAME;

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

        $this->assertSame('/categories/1', $this->generate());
    }

    public function testItPreservesQueryParams()
    {
        $this->request->query->set('action', 'list');

        $this->assertSame('/users?action=list', $this->generate());
    }

    public function testItPreservesDataTableUrlQueryParameters()
    {
        $url = $this->generate($this->createDataTableViewMock(['foo' => 'bar']));

        $this->assertSame('/users?foo=bar', $url);
    }

    public function testItIncludesEmptyFilterParameters()
    {
        $this->request->query->set(self::FILTRATION_PARAMETER_NAME, [
            'author:name' => ['value' => 'John'],
            'firstName' => ['value' => 'John', 'operator' => 'contains'],
            'lastName' => ['value' => 'Doe', 'operator' => 'contains'],
        ]);

        $url = $this->generate(
            $this->createDataTableViewMock(),
            $this->createFilterViewMock('firstName', operatorSelectable: true),
            $this->createFilterViewMock('lastName', operatorSelectable: false),
            $this->createFilterViewMock('author.name', operatorSelectable: false, formName: 'author:name'),
        );

        $this->assertSame(
            '/users?filter_users[author:name][value]='
            .'&filter_users[firstName][value]='
            .'&filter_users[lastName][value]=&filter_users[lastName][operator]=contains',
            $url,
        );
    }

    public function testItOverridesCurrentPageNumberToFirst()
    {
        $this->request->query->set(self::PAGE_PARAMETER_NAME, 3);

        $dataTableView = $this->createDataTableViewMock([self::PAGE_PARAMETER_NAME => 2]);
        $dataTableView->vars['pagination_enabled'] = true;

        $this->assertSame('/users?page_users=1', $this->generate($dataTableView));
    }

    public function testItMergesEverythingTogether(): void
    {
        $this->openCategoryPage();
        $this->request->query->set('action', 'list');

        $dataTableView = $this->createDataTableViewMock(['foo' => 'bar']);
        $dataTableView->vars['pagination_enabled'] = true;

        $url = $this->generate(
            $dataTableView,
            $this->createFilterViewMock('firstName', operatorSelectable: true),
            $this->createFilterViewMock('lastName', operatorSelectable: false),
        );

        $this->assertSame(
            '/categories/1?action=list&foo=bar'
            .'&filter_users[firstName][value]=&filter_users[lastName][value]='
            .'&page_users=1',
            $url,
        );
    }

    private function openCategoryPage(): void
    {
        $this->request->attributes->set('_route', self::CATEGORY_ROUTE_NAME);
        $this->request->attributes->set('_route_params', ['id' => 1]);
    }

    private function generate(?DataTableView $dataTableView = null, FilterView ...$filterViews): string
    {
        $dataTableView ??= $this->createStub(DataTableView::class);

        $filterClearUrlGenerator = new FilterClearUrlGenerator($this->requestStack, $this->urlGenerator);

        return urldecode($filterClearUrlGenerator->generate($dataTableView, ...$filterViews));
    }

    private function createDataTableViewMock(array $urlQueryParameters = []): DataTableView
    {
        $dataTableView = $this->createStub(DataTableView::class);
        $dataTableView->vars['filtration_parameter_name'] = self::FILTRATION_PARAMETER_NAME;
        $dataTableView->vars['page_parameter_name'] = self::PAGE_PARAMETER_NAME;
        $dataTableView->vars['url_query_parameters'] = $urlQueryParameters;

        return $dataTableView;
    }

    private function createFilterViewMock(
        string $name,
        bool $operatorSelectable,
        ?string $formName = null,
    ): Stub&FilterView {
        $filterView = $this->createStub(FilterView::class);
        $filterView->vars['name'] = $name;
        $filterView->vars['form_name'] = $formName ?? $name;
        $filterView->vars['operator_selectable'] = $operatorSelectable;

        $filterView->parent = $this->createDataTableViewMock();
        $filterView->data = null;

        return $filterView;
    }
}
