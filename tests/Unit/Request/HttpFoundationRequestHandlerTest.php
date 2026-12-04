<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Request;

use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\Pagination;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationView;
use Kreyu\Bundle\DataTableBundle\Request\HttpFoundationRequestHandler;
use Kreyu\Bundle\DataTableBundle\Test\DataTableIntegrationTestCase;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class HttpFoundationRequestHandlerTest extends DataTableIntegrationTestCase
{
    private const ROUTE_NAME = 'users_index';
    private const NEXT_PAGE_CURSOR = 'cursor-after-page-1';
    private const HOST = 'example.com';
    private const BASE_URL = '/sub';

    private UriSigner $uriSigner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uriSigner = new UriSigner(
            'test-secret',
            PaginationUrlGenerator::SIGNATURE_HASH_PARAMETER,
            PaginationUrlGenerator::SIGNATURE_EXPIRATION_PARAMETER,
        );
    }

    public function testSortIgnoresMalformedEntries(): void
    {
        $dataTable = $this
            ->createDataTableBuilder()
            ->addColumn('id', options: ['sort' => true])
            ->addColumn('name', options: ['sort' => true])
            ->addColumn('title', options: ['sort' => true])
            ->getDataTable()
        ;

        $parameterName = $dataTable->getConfig()->getSortParameterName();

        $dataTable->handleRequest(new Request([
            $parameterName => ['id' => 'sideways', 'name' => ['x'], 'title' => 'desc'],
        ]));

        $sortingColumns = $dataTable->getSortingData()?->getColumns() ?? [];

        $this->assertSame(['title'], array_keys($sortingColumns));
        $this->assertSame(\SortDirection::Descending, $sortingColumns['title']->getDirection());
    }

    public function testPaginateFallsBackToDefaultPerPageOutsideChoices(): void
    {
        $builder = $this->createDataTableBuilder(['per_page_choices' => [10, 25]]);
        $builder->setDefaultPaginationData(new PaginationData(page: 1, perPage: 10));

        $dataTable = $builder->getDataTable();
        $config = $dataTable->getConfig();

        $dataTable->handleRequest(new Request([
            $config->getPageParameterName() => '2',
            $config->getPerPageParameterName() => '1000000',
        ]));

        $this->assertSame(2, $dataTable->getPaginationData()?->getPage());
        $this->assertSame(10, $dataTable->getPaginationData()?->getPerPage());
    }

    public function testPaginateReadsCursorFromSignedNextPageLink(): void
    {
        $dataTable = $this->createDataTableBuilder(['keyset' => true])->getDataTable();
        $nextPageUrl = $this->generateNextPageUrl($dataTable);

        $dataTable->handleRequest($this->createRequestUnderBaseUrl($nextPageUrl));

        $this->assertSame(2, $dataTable->getPaginationData()?->getPage());
        $this->assertSame(self::NEXT_PAGE_CURSOR, $dataTable->getPaginationData()?->getCursor());
    }

    public function testPaginateDropsCursorFromEditedNextPageLink(): void
    {
        $dataTable = $this->createDataTableBuilder(['keyset' => true])->getDataTable();
        $nextPageUrl = $this->generateNextPageUrl($dataTable);
        $pageParameterName = $dataTable->getConfig()->getPageParameterName();

        $dataTable->handleRequest($this->createRequestUnderBaseUrl($nextPageUrl, [$pageParameterName => '3']));

        $this->assertSame(3, $dataTable->getPaginationData()?->getPage());
        $this->assertNull($dataTable->getPaginationData()?->getCursor());
    }

    /**
     * @param array<string, mixed> $options
     */
    private function createDataTableBuilder(array $options = []): DataTableBuilderInterface
    {
        $options['request_handler'] = new HttpFoundationRequestHandler($this->uriSigner);

        return $this->dataTableFactory->createBuilder(DataTableType::class, [], $options);
    }

    private function generateNextPageUrl(DataTableInterface $dataTable): string
    {
        $config = $dataTable->getConfig();

        $request = new Request();
        $request->attributes->set('_route', self::ROUTE_NAME);

        $requestStack = new RequestStack();
        $requestStack->push($request);

        $routes = new RouteCollection();
        $routes->add(self::ROUTE_NAME, new Route('/users'));

        $dataTableView = $dataTable->createView();
        $dataTableView->pagination = new PaginationView($dataTableView, new Pagination(
            currentPageNumber: 1,
            currentPageItemCount: 25,
            totalItemCount: 100,
            itemNumberPerPage: 25,
            nextPageCursor: self::NEXT_PAGE_CURSOR,
        ));

        $this->assertSame($config->getCursorParameterName(), $dataTableView->vars['cursor_parameter_name']);

        $urlGenerator = new PaginationUrlGenerator(
            $requestStack,
            new UrlGenerator($routes, new RequestContext(baseUrl: self::BASE_URL, host: self::HOST)),
            $this->uriSigner,
        );

        $nextPageUrl = $urlGenerator->generate($dataTableView, 2);

        $this->assertStringStartsWith('http://'.self::HOST.self::BASE_URL.'/users?', $nextPageUrl);

        return $nextPageUrl;
    }

    /**
     * @param array<string, string> $parameters
     */
    private function createRequestUnderBaseUrl(string $url, array $parameters = []): Request
    {
        $request = Request::create($url, parameters: $parameters, server: [
            'SCRIPT_FILENAME' => '/app/public/index.php',
            'SCRIPT_NAME' => self::BASE_URL.'/index.php',
        ]);

        $this->assertSame(self::BASE_URL, $request->getBaseUrl());
        $this->assertSame('/users', $request->getPathInfo());

        return $request;
    }
}
