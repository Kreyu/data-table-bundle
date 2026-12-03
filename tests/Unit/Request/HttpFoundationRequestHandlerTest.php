<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Request;

use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Request\HttpFoundationRequestHandler;
use Kreyu\Bundle\DataTableBundle\Test\DataTableIntegrationTestCase;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Symfony\Component\HttpFoundation\Request;

class HttpFoundationRequestHandlerTest extends DataTableIntegrationTestCase
{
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
        $this->assertSame('desc', $sortingColumns['title']->getDirection());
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

    /**
     * @param array<string, mixed> $options
     */
    private function createDataTableBuilder(array $options = []): DataTableBuilderInterface
    {
        $options['request_handler'] = new HttpFoundationRequestHandler();

        return $this->dataTableFactory->createBuilder(DataTableType::class, [], $options);
    }
}
