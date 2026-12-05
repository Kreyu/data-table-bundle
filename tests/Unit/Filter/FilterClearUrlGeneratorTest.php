<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Filter;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Filter\FilterClearUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class FilterClearUrlGeneratorTest extends TestCase
{
    private const ROUTE_NAME = 'users_index';
    private const DATA_TABLE_NAME = 'users';
    private const PAGE_PARAMETER_NAME = 'page_'.self::DATA_TABLE_NAME;
    private const FILTRATION_PARAMETER_NAME = 'filter_'.self::DATA_TABLE_NAME;

    private Request $request;
    private RequestStack $requestStack;
    private MockObject&UrlGeneratorInterface $urlGenerator;

    protected function setUp(): void
    {
        $this->request = new Request();
        $this->request->attributes->set('_route', self::ROUTE_NAME);

        $this->requestStack = new RequestStack();
        $this->requestStack->push($this->request);

        $this->urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $this->urlGenerator->method('generate')->willReturn('');
    }

    public function testItPreservesRouteParams()
    {
        $this->request->attributes->set('_route_params', ['id' => 1]);

        $this->urlGenerator
            ->expects($this->once())
            ->method('generate')
            ->with(self::ROUTE_NAME, [
                'id' => 1,
            ])
        ;

        $this->generate();
    }

    public function testItPreservesQueryParams()
    {
        $this->request->query->set('action', 'list');

        $this->urlGenerator
            ->expects($this->once())
            ->method('generate')
            ->with(self::ROUTE_NAME, [
                'action' => 'list',
            ])
        ;

        $this->generate();
    }

    public function testItPreservesDataTableUrlQueryParameters()
    {
        $this->urlGenerator
            ->expects($this->once())
            ->method('generate')
            ->with(self::ROUTE_NAME, [
                'foo' => 'bar',
            ])
        ;

        $this->generate($this->createDataTableViewMock(['foo' => 'bar']));
    }

    public function testItIncludesEmptyFilterParameters()
    {
        $this->request->query->set(self::FILTRATION_PARAMETER_NAME, [
            'author:name' => ['value' => 'John'],
        ]);

        $this->urlGenerator
            ->expects($this->once())
            ->method('generate')
            ->with(self::ROUTE_NAME, [
                self::FILTRATION_PARAMETER_NAME => [
                    'author:name' => [
                        'value' => '',
                    ],
                    'firstName' => [
                        'value' => '',
                        'operator' => null,
                    ],
                    'lastName' => [
                        'value' => '',
                    ],
                ],
            ])
        ;

        $this->generate(
            $this->createDataTableViewMock(),
            $this->createFilterViewMock('firstName', operatorSelectable: true),
            $this->createFilterViewMock('lastName', operatorSelectable: false),
            $this->createFilterViewMock('author.name', operatorSelectable: false, formName: 'author:name'),
        );
    }

    public function testItOverridesCurrentPageNumberToFirst()
    {
        $this->request->query->set(self::PAGE_PARAMETER_NAME, 3);

        $dataTableView = $this->createDataTableViewMock([self::PAGE_PARAMETER_NAME => 2]);
        $dataTableView->vars['pagination_enabled'] = true;

        $this->urlGenerator
            ->expects($this->once())
            ->method('generate')
            ->with(self::ROUTE_NAME, [
                self::PAGE_PARAMETER_NAME => 1,
            ])
        ;

        $this->generate($dataTableView);
    }

    public function testItMergesEverythingTogether(): void
    {
        $this->request->attributes->set('_route_params', ['id' => 1]);
        $this->request->query->set('action', 'list');

        $this->urlGenerator
            ->expects($this->once())
            ->method('generate')
            ->with(self::ROUTE_NAME, [
                'id' => 1,
                'action' => 'list',
                'foo' => 'bar',
                self::PAGE_PARAMETER_NAME => 1,
                self::FILTRATION_PARAMETER_NAME => [
                    'firstName' => [
                        'value' => '',
                        'operator' => null,
                    ],
                    'lastName' => [
                        'value' => '',
                    ],
                ],
            ])
        ;

        $dataTableView = $this->createDataTableViewMock(['foo' => 'bar']);
        $dataTableView->vars['pagination_enabled'] = true;

        $this->generate(
            $dataTableView,
            $this->createFilterViewMock('firstName', operatorSelectable: true),
            $this->createFilterViewMock('lastName', operatorSelectable: false),
        );
    }

    private function generate(?DataTableView $dataTableView = null, FilterView ...$filterViews): void
    {
        $dataTableView ??= $this->createStub(DataTableView::class);

        $filterClearUrlGenerator = new FilterClearUrlGenerator($this->requestStack, $this->urlGenerator);
        $filterClearUrlGenerator->generate($dataTableView, ...$filterViews);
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
