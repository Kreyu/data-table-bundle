<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit;

use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterFactory;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterRegistry;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\CallbackExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ResolvedExporterTypeFactory;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterFactory;
use Kreyu\Bundle\DataTableBundle\Filter\FilterRegistry;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Filter\Type\CallbackFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\ResolvedFilterTypeFactory;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\StaticPersistenceSubjectProvider;
use Kreyu\Bundle\DataTableBundle\Persistence\TokenStoragePersistenceSubjectProvider;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationData;
use Kreyu\Bundle\DataTableBundle\Request\HttpFoundationRequestHandler;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Test\DataTableIntegrationTestCase;
use Kreyu\Bundle\DataTableBundle\Test\TypeRegistryArguments;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\RecordingProxyQuery;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Translation\TranslatableMessage;

class DataTableTest extends DataTableIntegrationTestCase
{
    public function testGetColumns()
    {
        $dataTable = $this
            ->createDataTableBuilder()
            ->addColumn('first', options: ['priority' => 1])
            ->addColumn('second', options: ['priority' => 2])
            ->addColumn('third', options: ['priority' => 3])
            ->addColumn('fourth', options: ['priority' => 4])
            ->addColumn('fifth', options: ['priority' => 5])
            ->getDataTable()
        ;

        $columns = array_keys($dataTable->getColumns());

        $this->assertEquals(['fifth', 'fourth', 'third', 'second', 'first'], $columns);
    }

    public function testGetColumnsRespectsPersonalization()
    {
        $dataTable = $this
            ->createDataTableBuilder(['personalization_enabled' => true])
            ->addColumn('first', options: ['priority' => 1])
            ->addColumn('second', options: ['priority' => 2])
            ->addColumn('third', options: ['priority' => 3])
            ->addColumn('fourth', options: ['priority' => 4])
            ->addColumn('fifth', options: ['priority' => 100, 'personalizable' => false])
            ->getDataTable()
        ;

        $dataTable->setPersonalizationData(PersonalizationData::fromArray([
            'columns' => [
                'first' => ['priority' => 5],
                'second' => ['priority' => 4],
                'third' => ['priority' => 3],
                'fourth' => ['priority' => 2],
                // Should be ignored, because column has "personalizable" option set to false
                'fifth' => ['priority' => 1],
            ],
        ]));

        $columns = array_keys($dataTable->getColumns());

        $this->assertEquals(['fifth', 'first', 'second', 'third', 'fourth'], $columns);
    }

    public function testGetColumnsWithEmptyPersonalizationData()
    {
        $dataTable = $this
            ->createDataTableBuilder(['personalization_enabled' => true])
            ->addColumn('first', options: ['priority' => 1])
            ->addColumn('second', options: ['priority' => 2])
            ->getDataTable()
        ;

        $dataTable->setPersonalizationData(PersonalizationData::fromArray([]));

        $columns = array_keys($dataTable->getColumns());

        $this->assertEquals(['second', 'first'], $columns);
    }

    public function testGetColumnsIgnoresDisabledPersonalization()
    {
        $dataTable = $this
            ->createDataTableBuilder(['personalization_enabled' => false])
            ->addColumn('first', options: ['priority' => 1])
            ->addColumn('second', options: ['priority' => 2])
            ->addColumn('third', options: ['priority' => 3])
            ->addColumn('fourth', options: ['priority' => 4])
            ->addColumn('fifth', options: ['priority' => 5])
            ->getDataTable()
        ;

        $dataTable->setPersonalizationData(PersonalizationData::fromArray([
            'columns' => [
                'first' => ['priority' => 5],
                'second' => ['priority' => 4],
                'third' => ['priority' => 3],
                'fourth' => ['priority' => 2],
                'fifth' => ['priority' => 1],
            ],
        ]));

        $columns = array_keys($dataTable->getColumns());

        $this->assertEquals(['fifth', 'fourth', 'third', 'second', 'first'], $columns);
    }

    public function testGetVisibleColumns()
    {
        $dataTable = $this
            ->createDataTableBuilder()
            ->addColumn('first', options: ['priority' => 1, 'visible' => true])
            ->addColumn('second', options: ['priority' => 2, 'visible' => false])
            ->addColumn('third', options: ['priority' => 3, 'visible' => true])
            ->addColumn('fourth', options: ['priority' => 4, 'visible' => false])
            ->addColumn('fifth', options: ['priority' => 5, 'visible' => true])
            ->getDataTable()
        ;

        $columns = array_keys($dataTable->getVisibleColumns());

        $this->assertEquals(['fifth', 'third', 'first'], $columns);
    }

    public function testGetVisibleColumnsRespectsPersonalization()
    {
        $dataTable = $this
            ->createDataTableBuilder(['personalization_enabled' => true])
            ->addColumn('first', options: ['priority' => 1, 'visible' => true])
            ->addColumn('second', options: ['priority' => 2, 'visible' => false])
            ->addColumn('third', options: ['priority' => 3, 'visible' => true])
            ->addColumn('fourth', options: ['priority' => 4, 'visible' => false])
            ->addColumn('fifth', options: ['priority' => 100, 'visible' => true, 'personalizable' => false])
            ->getDataTable()
        ;

        $dataTable->setPersonalizationData(PersonalizationData::fromArray([
            'columns' => [
                'first' => ['priority' => 5, 'visible' => false],
                'second' => ['priority' => 4, 'visible' => true],
                'third' => ['priority' => 3, 'visible' => false],
                'fourth' => ['priority' => 2, 'visible' => true],
                // Should be ignored, because column has "personalizable" option set to false
                'fifth' => ['priority' => 1, 'visible' => false],
            ],
        ]));

        $columns = array_keys($dataTable->getVisibleColumns());

        $this->assertEquals(['fifth', 'second', 'fourth'], $columns);
    }

    public function testGetVisibleColumnsIgnoresDisabledPersonalization()
    {
        $dataTable = $this
            ->createDataTableBuilder(['personalization_enabled' => false])
            ->addColumn('first', options: ['priority' => 1, 'visible' => true])
            ->addColumn('second', options: ['priority' => 2, 'visible' => false])
            ->addColumn('third', options: ['priority' => 3, 'visible' => true])
            ->addColumn('fourth', options: ['priority' => 4, 'visible' => false])
            ->addColumn('fifth', options: ['priority' => 5, 'visible' => true])
            ->getDataTable()
        ;

        $dataTable->setPersonalizationData(PersonalizationData::fromArray([
            'columns' => [
                'first' => ['priority' => 5, 'visible' => false],
                'second' => ['priority' => 4, 'visible' => true],
                'third' => ['priority' => 3, 'visible' => false],
                'fourth' => ['priority' => 2, 'visible' => true],
                'fifth' => ['priority' => 1, 'visible' => false],
            ],
        ]));

        $columns = array_keys($dataTable->getVisibleColumns());

        $this->assertEquals(['fifth', 'third', 'first'], $columns);
    }

    public function testGetHiddenColumns()
    {
        $dataTable = $this
            ->createDataTableBuilder()
            ->addColumn('first', options: ['visible' => true])
            ->addColumn('second', options: ['visible' => false])
            ->addColumn('third', options: ['visible' => true])
            ->addColumn('fourth', options: ['visible' => false])
            ->addColumn('fifth', options: ['visible' => true])
            ->getDataTable()
        ;

        $columns = array_keys($dataTable->getHiddenColumns());

        $this->assertEquals(['second', 'fourth'], $columns);
    }

    public function testGetHiddenColumnsRespectsPersonalization()
    {
        $dataTable = $this
            ->createDataTableBuilder(['personalization_enabled' => true])
            ->addColumn('first', options: ['priority' => 1, 'visible' => true])
            ->addColumn('second', options: ['priority' => 2, 'visible' => false])
            ->addColumn('third', options: ['priority' => 3, 'visible' => true])
            ->addColumn('fourth', options: ['priority' => 100, 'visible' => false, 'personalizable' => false])
            ->addColumn('fifth', options: ['priority' => 5, 'visible' => true])
            ->getDataTable()
        ;

        $dataTable->setPersonalizationData(PersonalizationData::fromArray([
            'columns' => [
                'first' => ['priority' => 5, 'visible' => false],
                'second' => ['priority' => 4, 'visible' => true],
                'third' => ['priority' => 3, 'visible' => false],
                // Should be ignored, because column has "personalizable" option set to false
                'fourth' => ['priority' => 2, 'visible' => true],
                'fifth' => ['priority' => 1, 'visible' => false],
            ],
        ]));

        $columns = array_keys($dataTable->getHiddenColumns());

        $this->assertEquals(['fourth', 'first', 'third', 'fifth'], $columns);
    }

    public function testGetHiddenColumnsIgnoresDisabledPersonalization()
    {
        $dataTable = $this
            ->createDataTableBuilder(['personalization_enabled' => false])
            ->addColumn('first', options: ['priority' => 1, 'visible' => true])
            ->addColumn('second', options: ['priority' => 2, 'visible' => false])
            ->addColumn('third', options: ['priority' => 3, 'visible' => true])
            ->addColumn('fourth', options: ['priority' => 4, 'visible' => false])
            ->addColumn('fifth', options: ['priority' => 5, 'visible' => true])
            ->getDataTable()
        ;

        $dataTable->setPersonalizationData(PersonalizationData::fromArray([
            'columns' => [
                'first' => ['priority' => 5, 'visible' => false],
                'second' => ['priority' => 4, 'visible' => true],
                'third' => ['priority' => 3, 'visible' => false],
                'fourth' => ['priority' => 2, 'visible' => true],
                'fifth' => ['priority' => 1, 'visible' => false],
            ],
        ]));

        $columns = array_keys($dataTable->getHiddenColumns());

        $this->assertEquals(['fourth', 'second'], $columns);
    }

    public function testGetExportableColumns()
    {
        $dataTable = $this
            ->createDataTableBuilder()
            ->addColumn('first', options: [
                'priority' => 1,
                'visible' => true,
                'export' => true,
            ])
            ->addColumn('second', options: [
                'priority' => 2,
                'visible' => true,
                'export' => [
                    'visible' => false,
                ],
            ])
            ->addColumn('third', options: [
                'priority' => 3,
                'visible' => true,
                'export' => [
                    'priority' => 100,
                ],
            ])
            ->addColumn('fourth', options: [
                'priority' => 4,
                'visible' => false,
                'export' => [
                    'visible' => true,
                ],
            ])
            ->addColumn('fifth', options: [
                'priority' => 5,
                'visible' => true,
                'export' => false,
            ])
            ->getDataTable()
        ;

        $columns = array_keys($dataTable->getExportableColumns());

        $this->assertEquals(['third', 'fourth', 'first'], $columns);
    }

    public function testGetExportableColumnsRespectsPersonalization()
    {
        $dataTable = $this
            ->createDataTableBuilder(['personalization_enabled' => true])
            ->addColumn('first', options: [
                'priority' => 1,
                'visible' => true,
                'export' => true,
            ])
            ->addColumn('second', options: [
                'priority' => 2,
                'visible' => true,
                'export' => [
                    'visible' => false,
                ],
            ])
            ->addColumn('third', options: [
                'priority' => 3,
                'visible' => true,
                'export' => [
                    'priority' => 100,
                ],
            ])
            ->addColumn('fourth', options: [
                'priority' => 4,
                'visible' => false,
                'export' => [
                    'visible' => true,
                    'personalizable' => false,
                ],
            ])
            ->addColumn('fifth', options: [
                'priority' => 5,
                'visible' => true,
                'export' => false,
            ])
            ->getDataTable()
        ;

        $dataTable->setPersonalizationData(PersonalizationData::fromArray([
            'columns' => [
                'first' => ['priority' => 5, 'visible' => false],
                'second' => ['priority' => 4, 'visible' => true],
                'third' => ['priority' => 3, 'visible' => false],
                'fourth' => ['priority' => 2, 'visible' => false],
                'fifth' => ['priority' => 1, 'visible' => false],
            ],
        ]));

        $columns = array_keys($dataTable->getExportableColumns());

        $this->assertEquals(['second', 'fourth'], $columns);
    }

    public function testGetExportableColumnsIgnoresDisabledPersonalization()
    {
        $dataTable = $this
            ->createDataTableBuilder(['personalization_enabled' => false])
            ->addColumn('first', options: [
                'priority' => 1,
                'visible' => true,
                'export' => true,
            ])
            ->addColumn('second', options: [
                'priority' => 2,
                'visible' => true,
                'export' => [
                    'visible' => false,
                ],
            ])
            ->addColumn('third', options: [
                'priority' => 3,
                'visible' => true,
                'export' => [
                    'priority' => 100,
                ],
            ])
            ->addColumn('fourth', options: [
                'priority' => 4,
                'visible' => false,
                'export' => [
                    'visible' => true,
                ],
            ])
            ->addColumn('fifth', options: [
                'priority' => 5,
                'visible' => true,
                'export' => false,
            ])
            ->getDataTable()
        ;

        $dataTable->setPersonalizationData(PersonalizationData::fromArray([
            'columns' => [
                'first' => ['priority' => 5, 'visible' => false],
                'second' => ['priority' => 4, 'visible' => true],
                'third' => ['priority' => 3, 'visible' => false],
                'fourth' => ['priority' => 2, 'visible' => false],
                'fifth' => ['priority' => 1, 'visible' => false],
            ],
        ]));

        $columns = array_keys($dataTable->getExportableColumns());

        $this->assertEquals(['third', 'fourth', 'first'], $columns);
    }

    public function testExportWithoutExportableColumnFails()
    {
        $exporterFactory = new ExporterFactory(new ExporterRegistry(
            types: TypeRegistryArguments::createTypes([new ExporterType(), new CallbackExporterType()]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedExporterTypeFactory(),
        ));

        $dataTable = $this->dataTableFactory
            ->createNamedBuilder(
                'products',
                DataTableType::class,
                [['name' => 'Desk']],
                [
                    'exporting_enabled' => true,
                    'exporter_factory' => $exporterFactory,
                ],
            )
            ->addColumn('name')
            ->addExporter('csv', CallbackExporterType::class, [
                'callback' => static fn (): ExportFile => new ExportFile(__FILE__),
            ])
            ->getDataTable()
        ;

        $this->expectExceptionObject(new LogicException(
            'The data table "products" has no column to export. Set "export" to true on the columns to export.',
        ));

        $dataTable->export();
    }

    public function testColumnVisibilityGroupSelectedByRequestFiltersVisibleHiddenAndExportableColumns()
    {
        $dataTable = $this
            ->createDataTableBuilder([
                'column_visibility_groups' => ['default' => 'Default', 'address' => new TranslatableMessage('Address')],
                'personalization_enabled' => true,
                'personalization_form_factory' => Forms::createFormFactory(),
                'request_handler' => new HttpFoundationRequestHandler(),
            ])
            ->addColumn('id', options: ['priority' => 4, 'export' => true])
            ->addColumn('name', options: ['priority' => 3, 'export' => true, 'column_visibility_groups' => ['default']])
            ->addColumn('street', options: [
                'priority' => 2,
                'export' => true,
                'column_visibility_groups' => ['address'],
            ])
            ->addColumn('city', options: [
                'priority' => 1,
                'export' => true,
                'column_visibility_groups' => ['default', 'address'],
            ])
            ->getDataTable()
        ;

        $dataTable->setPersonalizationData(PersonalizationData::fromArray([
            'columns' => [
                'city' => ['priority' => 1, 'visible' => false],
            ],
        ]));

        $this->assertSame('default', $dataTable->getColumnVisibilityGroup());

        $parameterName = $dataTable->getConfig()->getColumnVisibilityGroupParameterName();
        $dataTable->handleRequest(new Request([$parameterName => 'address']));

        $this->assertSame('address', $dataTable->getColumnVisibilityGroup());
        $this->assertSame(['id', 'street'], array_keys($dataTable->getVisibleColumns()));
        $this->assertSame(['name', 'city'], array_keys($dataTable->getHiddenColumns()));
        $this->assertSame(['id', 'street'], array_keys($dataTable->getExportableColumns()));
    }

    public function testFilterAfterSortReplacesPreviousFiltersAndKeepsSorting()
    {
        $dataTable = $this->createFilterableDataTableBuilder()->getDataTable();

        $dataTable->filter(FiltrationData::fromArray(['name' => 'first']));
        $dataTable->sort(SortingData::fromArray(['id' => 'asc']));
        $dataTable->filter(FiltrationData::fromArray(['name' => 'second']));

        $query = $dataTable->getQuery();

        $this->assertInstanceOf(RecordingProxyQuery::class, $query);
        $this->assertSame(['second'], $query->getFilterValues());
        $this->assertSame(['id'], $query->getSortedColumnNames());
    }

    public function testFilterKeepsQueryChangesMadeBeforeIt()
    {
        $dataTable = $this->createFilterableDataTableBuilder()->getDataTable();

        $this->addQueryRestriction($dataTable, 'owner');

        $dataTable->filter(FiltrationData::fromArray(['name' => 'first']));
        $dataTable->filter(FiltrationData::fromArray(['name' => 'second']));

        $query = $dataTable->getQuery();

        $this->assertInstanceOf(RecordingProxyQuery::class, $query);
        $this->assertSame(['owner', 'second'], $query->getFilterValues());
    }

    public function testFiltrationKeepsQueryChangesMadeInPreInitialize()
    {
        $builder = $this->createFilterableDataTableBuilder();
        $builder->setDefaultFiltrationData(FiltrationData::fromArray(['name' => 'default']));
        $builder->addEventListener(
            DataTableEvents::PRE_INITIALIZE,
            fn (DataTableEvent $event) => $this->addQueryRestriction($event->getDataTable(), 'owner'),
        );

        $dataTable = $builder->getDataTable();
        $dataTable->initialize();

        $query = $dataTable->getQuery();

        $this->assertInstanceOf(RecordingProxyQuery::class, $query);
        $this->assertSame(['owner', 'default'], $query->getFilterValues());

        $filteredDataTable = $builder->getDataTable();
        $filteredDataTable->filter(FiltrationData::fromArray(['name' => 'requested']));
        $filteredDataTable->initialize();

        $filteredQuery = $filteredDataTable->getQuery();

        $this->assertInstanceOf(RecordingProxyQuery::class, $filteredQuery);
        $this->assertSame(['owner', 'requested'], $filteredQuery->getFilterValues());
    }

    public function testSortingPersistedByVersion033IsApplied()
    {
        $payload = <<<'PAYLOAD'
            O:48:"Kreyu\Bundle\DataTableBundle\Sorting\SortingData":1:{s:57:"\0Kreyu\Bundle\DataTableBundle\Sorting\SortingData\0columns";a:1:{s:2:"id";O:54:"Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData":3:{s:68:"\0Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData\0propertyPath";N;s:60:"\0Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData\0name";s:2:"id";s:65:"\0Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData\0direction";s:4:"desc";}}}
            PAYLOAD;

        $persistenceAdapter = $this->createStub(PersistenceAdapterInterface::class);
        $persistenceAdapter->method('read')->willReturnCallback(
            static fn (): mixed => unserialize(str_replace('\0', "\0", $payload)),
        );

        $dataTable = $this
            ->createDataTableBuilder([
                'sorting_persistence_enabled' => true,
                'sorting_persistence_adapter' => $persistenceAdapter,
                'sorting_persistence_subject_provider' => new StaticPersistenceSubjectProvider(),
            ])
            ->addColumn('id', options: ['sort' => true])
            ->getDataTable()
        ;

        $dataTable->initialize();

        $this->assertSame(\SortDirection::Descending, $dataTable->getSortingData()?->getColumn('id')?->getDirection());
    }

    public function testPersistenceIsSkippedWithoutPersistenceSubject()
    {
        $persistenceAdapter = $this->createMock(PersistenceAdapterInterface::class);
        $persistenceAdapter->expects($this->never())->method('read');
        $persistenceAdapter->expects($this->never())->method('write');

        $dataTable = $this
            ->createDataTableBuilder([
                'pagination_persistence_enabled' => true,
                'pagination_persistence_adapter' => $persistenceAdapter,
                'pagination_persistence_subject_provider' => new TokenStoragePersistenceSubjectProvider(
                    new TokenStorage(),
                ),
            ])
            ->addColumn('id')
            ->getDataTable()
        ;

        $dataTable->createView();
        $dataTable->paginate(new PaginationData(page: 2));

        $this->assertSame(2, $dataTable->getPaginationData()?->getPage());
    }

    /**
     * @param array<string, mixed> $options
     */
    private function createDataTableBuilder(array $options = []): DataTableBuilderInterface
    {
        return $this->dataTableFactory->createBuilder(DataTableType::class, [], $options);
    }

    private function createFilterableDataTableBuilder(): DataTableBuilderInterface
    {
        $filterFactory = new FilterFactory(new FilterRegistry(
            types: TypeRegistryArguments::createTypes([new FilterType(), new CallbackFilterType()]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedFilterTypeFactory(),
        ));

        return $this->dataTableFactory
            ->createBuilder(DataTableType::class, new RecordingProxyQuery(), [
                'filtration_enabled' => true,
                'filter_factory' => $filterFactory,
            ])
            ->addColumn('id', options: ['sort' => true])
            ->addFilter('name', CallbackFilterType::class, [
                'callback' => static fn (RecordingProxyQuery $query, FilterData $data) => $query->addFilterValue(
                    $data->getValue(),
                ),
            ])
        ;
    }

    private function addQueryRestriction(DataTableInterface $dataTable, string $value): void
    {
        $query = $dataTable->getQuery();

        $this->assertInstanceOf(RecordingProxyQuery::class, $query);

        $query->addFilterValue($value);
    }
}
