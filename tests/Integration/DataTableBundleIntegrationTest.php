<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Kreyu\Bundle\DataTableBundle\Action\ActionBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Action\BatchSelectionUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Action\Type\ActionTypeInterface;
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory\ExpressionFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory\ExpressionFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ParameterFactory\ParameterFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ParameterFactory\ParameterFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\AliasResolver;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\AliasResolverInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQuery;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmResultSetFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmResultSetFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\DependencyInjection\Configuration;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Kreyu\Bundle\DataTableBundle\Filter\Type\CallbackFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\SearchFilterType;
use Kreyu\Bundle\DataTableBundle\Persistence\ChainPersistenceClearer;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceClearerInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\StaticPersistenceSubjectProvider;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationColumnData;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationData;
use Kreyu\Bundle\DataTableBundle\Query\ArrayProxyQuery;
use Kreyu\Bundle\DataTableBundle\Query\ListQuery;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Query\ResultSet;
use Kreyu\Bundle\DataTableBundle\Request\DataTableUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Request\HttpFoundationRequestHandler;
use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Article;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\TestEntityManagerFactory;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormErrorIterator;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Twig\Environment;

class DataTableBundleIntegrationTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return DataTableTestKernel::class;
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        restore_exception_handler();
    }

    public static function tearDownAfterClass(): void
    {
        (new Filesystem())->remove(DataTableTestKernel::tempDir());
    }

    public function testKernelBootsAndCompilesTheContainer(): void
    {
        self::bootKernel(['debug' => false]);

        $this->assertTrue(self::getContainer()->has(DataTableFactoryInterface::class));
        $this->assertInstanceOf(
            DataTableFactoryInterface::class,
            self::getContainer()->get(DataTableFactoryInterface::class),
        );
    }

    public function testFactoryCreatesADataTable(): void
    {
        self::bootKernel(['debug' => false]);

        $factory = self::getContainer()->get(DataTableFactoryInterface::class);
        $this->assertInstanceOf(DataTableFactoryInterface::class, $factory);

        $this->assertInstanceOf(DataTableInterface::class, $factory->create(DataTableType::class, []));
    }

    public function testTwigDataTableExtensionIsRegistered(): void
    {
        self::bootKernel(['debug' => false]);

        $this->assertTrue(self::getContainer()->has('kreyu_data_table.twig.data_table_extension'));
    }

    public function testPersistenceAndRequestHandlerInterfacesAreAliased(): void
    {
        $container = $this->compileContainerWithoutRemovingServices();

        $this->assertSame(
            ChainPersistenceClearer::class,
            $container->findDefinition(PersistenceClearerInterface::class)->getClass(),
        );
        $this->assertSame(
            HttpFoundationRequestHandler::class,
            $container->findDefinition(RequestHandlerInterface::class)->getClass(),
        );

        /** @var TaggedIteratorArgument $clearers */
        $clearers = $container->getDefinition('kreyu_data_table.persistence.clearer.chain')->getArgument(0);
        $this->assertEquals([new Reference('kreyu_data_table.persistence.clearer.cache')], $clearers->getValues());

        $this->assertFalse(
            $container->has(PersistenceSubjectProviderInterface::class),
            'Without the security token storage the bundle must not alias the subject provider interface.',
        );
    }

    public function testDoctrineOrmCollaboratorInterfacesAreAliased(): void
    {
        $container = $this->compileContainerWithoutRemovingServices();

        $expectedClasses = [
            PaginatorFactoryInterface::class => PaginatorFactory::class,
            AliasResolverInterface::class => AliasResolver::class,
            DoctrineOrmResultSetFactoryInterface::class => DoctrineOrmResultSetFactory::class,
            ExpressionFactoryInterface::class => ExpressionFactory::class,
            ParameterFactoryInterface::class => ParameterFactory::class,
        ];

        foreach ($expectedClasses as $interface => $class) {
            $this->assertSame($class, $container->findDefinition($interface)->getClass());
        }
    }

    public function testColumnHeaderFilterIsPartOfTheFiltrationForm(): void
    {
        self::bootKernel(['debug' => false]);

        $appliedValues = [];
        $recordAppliedValue = static function (
            ProxyQueryInterface $query,
            FilterData $data,
            FilterInterface $filter,
        ) use (&$appliedValues): void {
            $appliedValues[$filter->getName()] = $data->getValue();
        };

        $factory = self::getContainer()->get(DataTableFactoryInterface::class);
        $this->assertInstanceOf(DataTableFactoryInterface::class, $factory);

        $builder = $factory->createNamedBuilder('products', DataTableType::class, new ArrayProxyQuery([]), [
            'personalization_enabled' => true,
        ]);
        $builder
            ->addColumn('name', TextColumnType::class, [
                'filter' => CallbackFilterType::class,
                'filter_options' => ['callback' => $recordAppliedValue],
            ])
            ->addColumn('author.name', TextColumnType::class, [
                'filter' => CallbackFilterType::class,
                'filter_options' => ['callback' => $recordAppliedValue],
            ])
            ->addFilter('city', CallbackFilterType::class, ['callback' => $recordAppliedValue])
        ;

        $dataTable = $builder->getDataTable();
        $dataTable->handleRequest(new Request([
            'filter_products' => [
                'name' => ['value' => 'Ann'],
                'author:name' => ['value' => 'Bob'],
                'city' => ['value' => 'Paris'],
            ],
        ]));

        $this->assertSame(['city' => 'Paris', 'name' => 'Ann', 'author.name' => 'Bob'], $appliedValues);

        $view = $dataTable->createView();
        $headerRow = $view->headerRow;
        $this->assertNotNull($headerRow);
        $this->assertSame(1, $view->vars['active_non_search_filter_count']);

        /** @var FormView $filtrationForm */
        $filtrationForm = $view->vars['filtration_form'];

        /** @var FormView $headerFilterForm */
        $headerFilterForm = $headerRow->offsetGet('name')->vars['filter_form'];

        $this->assertSame(['city'], array_keys($filtrationForm->children));
        $this->assertSame($filtrationForm, $headerFilterForm->parent);
        $this->assertSame('filter_products[name][value]', $headerFilterForm['value']->vars['full_name']);
        $this->assertSame(
            [
                'filter_products' => [
                    'city' => ['value' => 'Paris'],
                    'name' => ['value' => 'Ann'],
                    'author:name' => ['value' => 'Bob'],
                ],
                'page_products' => 1,
                'limit_products' => 25,
            ],
            $view->vars['url_query_parameters'],
        );

        /** @var array<string, string> $headerFilterValueAttr */
        $headerFilterValueAttr = $headerFilterForm['value']->vars['attr'];

        $this->assertSame($filtrationForm->vars['id'], $headerFilterValueAttr['form']);

        $hiddenNameColumn = new PersonalizationColumnData('name', visible: false);
        $dataTable->personalize(new PersonalizationData([$hiddenNameColumn]));

        $personalizedView = $dataTable->createView();

        /** @var FormView $personalizedFiltrationForm */
        $personalizedFiltrationForm = $personalizedView->vars['filtration_form'];

        $this->assertSame(['city', 'name'], array_keys($personalizedFiltrationForm->children));
        /** @var array<string, FormView> $personalizedHeaderFields */
        $personalizedHeaderFields = $personalizedFiltrationForm->vars['header_fields'];

        $this->assertSame(['author:name'], array_keys($personalizedHeaderFields));
    }

    public function testInvalidFilterValueIsNotAppliedAndRendersItsError(): void
    {
        self::bootKernel(['debug' => false]);

        $appliedValues = [];
        $recordAppliedValue = static function (
            ProxyQueryInterface $query,
            FilterData $data,
            FilterInterface $filter,
        ) use (&$appliedValues): void {
            $appliedValues[$filter->getName()] = $data->getValue();
        };

        $factory = self::getContainer()->get(DataTableFactoryInterface::class);
        $this->assertInstanceOf(DataTableFactoryInterface::class, $factory);

        $builder = $factory->createNamedBuilder('products', DataTableType::class, new ArrayProxyQuery([]));
        $builder->addFilter('stock', CallbackFilterType::class, [
            'callback' => $recordAppliedValue,
            'form_type' => NumberType::class,
        ]);

        $dataTable = $builder->getDataTable();
        $dataTable->handleRequest(new Request([
            'filter_products' => [
                'stock' => ['value' => 'abc'],
            ],
        ]));

        $this->assertSame([], $appliedValues);

        $view = $dataTable->createView();

        $this->assertFalse($dataTable->hasActiveFilters());

        /** @var FormView $filtrationForm */
        $filtrationForm = $view->vars['filtration_form'];
        $stockForm = $filtrationForm['stock'];

        /** @var FormErrorIterator<FormError> $stockErrors */
        $stockErrors = $stockForm->vars['errors'];

        $this->assertFalse($filtrationForm->vars['valid']);
        $this->assertTrue($view->vars['has_invalid_non_search_filters']);
        $this->assertSame('abc', $stockForm['value']->vars['value']);
        $this->assertSame(['value'], array_map(
            static fn (FormError $error): ?string => $error->getOrigin()?->getName(),
            iterator_to_array($stockErrors),
        ));
    }

    public function testActiveFiltersShowTheirFormValue(): void
    {
        $appliedFilterNames = [];
        $recordFilterName = static function (
            ProxyQueryInterface $query,
            FilterData $data,
            FilterInterface $filter,
        ) use (&$appliedFilterNames): void {
            $appliedFilterNames[] = $filter->getName();
        };

        $builder = $this->createProductsBuilder([]);
        $builder
            ->addFilter('operator', CallbackFilterType::class, [
                'callback' => $recordFilterName,
                'form_type' => EnumType::class,
                'form_options' => ['class' => Operator::class, 'choice_label' => 'name'],
            ])
            ->addFilter('createdAt', CallbackFilterType::class, [
                'callback' => $recordFilterName,
                'form_type' => DateType::class,
                'form_options' => ['widget' => 'single_text'],
            ])
            ->addFilter('inStock', CallbackFilterType::class, [
                'callback' => $recordFilterName,
                'form_type' => CheckboxType::class,
            ])
        ;

        $dataTable = $builder->getDataTable();
        $dataTable->handleRequest(new Request([
            'filter_products' => [
                'operator' => ['value' => 'contains'],
                'createdAt' => ['value' => '2026-05-04'],
            ],
        ]));

        $filterViews = $dataTable->createView()->filters;

        $this->assertSame(['operator', 'createdAt'], $appliedFilterNames);
        $this->assertEquals([new TranslatableMessage('Contains')], $filterViews['operator']->value);
        $this->assertIsString($filterViews['createdAt']->value);
        $this->assertStringContainsString('2026', $filterViews['createdAt']->value);
        $this->assertNull($filterViews['inStock']->value);
    }

    public function testFilteredUrlOpensTheTableWithOnlyTheGivenFilters(): void
    {
        $appliedValues = [];
        $recordAppliedValue = static function (
            ProxyQueryInterface $query,
            FilterData $data,
            FilterInterface $filter,
        ) use (&$appliedValues): void {
            $appliedValues[$filter->getName()] = $data->getValue();
        };

        $builder = $this->createProductsBuilder([]);
        $builder
            ->addFilter('author.name', CallbackFilterType::class, ['callback' => $recordAppliedValue])
            ->addFilter('operator', CallbackFilterType::class, [
                'callback' => $recordAppliedValue,
                'form_type' => EnumType::class,
                'form_options' => ['class' => Operator::class],
            ])
        ;

        $dataTable = $builder->getDataTable();
        $dataTable->handleRequest(Request::create('/?filter_products[author:name][value]=Ann&page_products=2'));

        $factory = self::getContainer()->get(DataTableFactoryInterface::class);
        $this->assertInstanceOf(DataTableFactoryInterface::class, $factory);

        $routes = new RouteCollection();
        $routes->add('products_index', new Route('/products'));

        $urlGenerator = new DataTableUrlGenerator(
            new RequestStack(),
            new UrlGenerator($routes, new RequestContext()),
            $factory,
        );
        $url = $urlGenerator->generateFiltered($dataTable, ['operator' => Operator::Contains], 'products_index');

        $this->assertSame('/products?filter_products[operator][value]=contains&page_products=1', urldecode($url));
        $this->assertSame('Ann', $dataTable->getFiltrationData()?->getFilterData('author.name')?->getValue());

        $appliedValues = [];
        $builder->getDataTable()->handleRequest(Request::create($url));

        $this->assertSame(['operator' => Operator::Contains], $appliedValues);

        $this->expectExceptionObject(new InvalidArgumentException(
            'The data table "products" has no filter "author". Defined filters: "author.name", "operator".',
        ));

        $urlGenerator->generateFiltered($dataTable, ['author' => 'Ann'], 'products_index');
    }

    public function testClosureGetsWhatTheUserChoseAndReturnsThePage(): void
    {
        self::bootKernel(['debug' => false]);

        $factory = self::getContainer()->get(DataTableFactoryInterface::class);
        $this->assertInstanceOf(DataTableFactoryInterface::class, $factory);

        $queries = [];
        $findPage = static function (ListQuery $query) use (&$queries): ResultSet {
            $queries[] = $query;

            return ResultSet::fromArray([['name' => 'Lamp']], totalItemCount: 21);
        };

        $dataTable = $factory
            ->createNamedBuilder('products', DataTableType::class, $findPage)
            ->addColumn('name', TextColumnType::class, ['property_path' => '[name]', 'sort' => 'product.name'])
            ->addFilter('search', SearchFilterType::class)
            ->addFilter('city', FilterType::class)
            ->getDataTable()
        ;
        $dataTable->handleRequest(new Request([
            'filter_products' => ['search' => ['value' => 'Lamp'], 'city' => ['value' => 'Paris']],
            'sort_products' => ['name' => 'desc'],
            'page_products' => '2',
            'limit_products' => '10',
        ]));

        $this->assertSame([['name' => 'Lamp']], [...$dataTable->getItems()]);
        $this->assertSame(3, $dataTable->getPagination()->getPageCount());
        $this->assertCount(1, $queries);
        $this->assertSame('Lamp', $queries[0]->getSearch());
        $this->assertSame('Paris', $queries[0]->getFilter('city'));
        $this->assertSame(['product.name' => 'desc'], $queries[0]->getSorting());
        $this->assertSame(10, $queries[0]->getLimit());
        $this->assertSame(10, $queries[0]->getOffset());
    }

    public function testDefaultsFormThemesConfigIsAccepted(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [
            ['defaults' => ['form_themes' => ['form/date_range_theme.html.twig']]],
        ]);

        /** @var array{form_themes: list<string>} $defaults */
        $defaults = $config['defaults'];

        $this->assertSame(['form/date_range_theme.html.twig'], $defaults['form_themes']);
    }

    public function testUnknownDefaultThemeFailsTheContainerBuild(): void
    {
        $this->expectExceptionObject(new InvalidConfigurationException(
            'Data table theme "acme" was not found. Create "tests/Fixtures/templates/data_table/theme/acme.html.twig", or use one of the built-in themes: "base", "bootstrap_5", "tabler", "daisyui", "tailwind".',
        ));

        $this->compileContainerWithoutRemovingServices(['defaults' => ['theme' => 'acme']]);
    }

    public function testZeroConfigRendersIconsWithIconsNone(): void
    {
        $builder = $this->createProductsBuilder([]);
        $builder->addRowAction('details', ButtonActionType::class, ['href' => '/products/details', 'icon' => 'eye']);

        $view = $builder->getDataTable()->createView();

        $this->assertSame(
            ['@KreyuDataTable/theme/base.html.twig', '@KreyuDataTable/theme/icons_none.html.twig'],
            $view->vars['themes'],
        );
        $this->assertMatchesRegularExpression(
            '~<a [^>]*href="/products/details"[^>]*>Details</a>~',
            $this->renderDataTable($view),
        );
    }

    public function testOnlyTheConfirmLinkOfAConfirmableBootstrapLinkHasTheUrl(): void
    {
        $builder = $this->createProductsBuilder(['themes' => ['@KreyuDataTable/theme/bootstrap_5.html.twig']]);
        $builder->addRowAction('archive', ButtonActionType::class, [
            'href' => '/products/archive',
            'confirmation' => true,
        ]);

        $html = $this->renderDataTable($builder->getDataTable()->createView());

        $document = new \DOMDocument();
        $document->loadHTML($html, LIBXML_NOERROR);
        $xpath = new \DOMXPath($document);

        $linkTexts = [];

        foreach ($xpath->query('//*[@href="/products/archive"]') ?: [] as $link) {
            $linkTexts[] = trim($link->textContent);
        }

        $trigger = $xpath->query(
            '//*[@data-testid="kreyu-products--row-action--archive--0--confirmation-trigger"]',
        ) ?: null;
        $triggerElement = $trigger?->item(0);

        $this->assertInstanceOf(\DOMElement::class, $triggerElement);
        $this->assertSame('button', $triggerElement->tagName);
        $this->assertFalse($triggerElement->hasAttribute('href'));
        $this->assertSame('#products--row-action--archive--0', $triggerElement->getAttribute('data-bs-target'));
        $this->assertSame(['Confirm'], $linkTexts);
    }

    public function testThemeListWithoutBaseRendersBaseBlocksAndFormBlocks(): void
    {
        $builder = $this->createProductsBuilder([
            'themes' => ['data_table/theme/minimal.html.twig', '@KreyuDataTable/theme/icons_none.html.twig'],
        ]);
        $builder->addFilter('city', CallbackFilterType::class, ['callback' => static function (): void {}]);

        $html = $this->renderDataTable($builder->getDataTable()->createView());

        $this->assertStringContainsString('aria-label="City"', $html);
    }

    public function testRowActionDisabledOptionsResolvePerRow(): void
    {
        $actionViews = $this->createRowActionViews('delete', FormActionType::class, [
            'method' => 'POST',
            'disabled' => static fn (array $product): bool => $product['name'] === 'Lamp',
            'disabled_reason' => static fn (array $product): string => $product['name'] === 'Lamp'
                ? 'Lamp has orders'
                : '',
        ]);

        $this->assertTrue($actionViews[0]->vars['disabled']);
        $this->assertSame('Lamp has orders', $actionViews[0]->vars['disabled_reason']);
        $this->assertFalse($actionViews[1]->vars['disabled']);
    }

    public function testClosuresOfAHiddenRowActionDoNotRun(): void
    {
        $actionViews = $this->createRowActionViews('invoice', ButtonActionType::class, [
            'visible' => static fn (array $product): bool => $product['name'] === 'Lamp',
            'href' => static fn (array $product): string => $product['name'] === 'Lamp'
                ? '/invoices/1'
                : throw new \LogicException('The row has no invoice.'),
        ]);

        $this->assertSame('/invoices/1', $actionViews[0]->vars['href']);
        $this->assertFalse($actionViews[1]->vars['visible']);
    }

    public function testModalActionSizeReachesTheView(): void
    {
        $actionViews = $this->createRowActionViews('details', ModalActionType::class, [
            'href' => '/products/details',
            'size' => 'xl',
        ]);

        $this->assertSame('xl', $actionViews[0]->vars['size']);
    }

    public function testBatchActionsAskForConfirmationByDefault(): void
    {
        $builder = $this->createProductsBuilder([]);
        $builder
            ->addAction('create', ButtonActionType::class, ['href' => '/products/create'])
            ->addBatchAction('delete', ButtonActionType::class, ['href' => '/products/delete'])
            ->addBatchAction('print', ButtonActionType::class, ['href' => '/products/print', 'confirmation' => false])
            ->addBatchAction('edit', ModalActionType::class, ['href' => '/products/edit'])
            ->addBatchAction('more', DropdownActionType::class, [
                'actions' => [
                    $builder->createAction('archive', LinkDropdownItemActionType::class, ['href' => '/archive']),
                ],
            ])
        ;

        $view = $builder->getDataTable()->createView();

        /** @var array<string, ActionView> $batchActions */
        $batchActions = $view->vars['batch_actions'];

        /** @var list<ActionView> $dropdownItems */
        $dropdownItems = $batchActions['more']->vars['actions'];

        $this->assertIsArray($batchActions['delete']->vars['confirmation']);
        $this->assertIsArray($dropdownItems[0]->vars['confirmation']);
        $this->assertFalse($batchActions['print']->vars['confirmation']);
        $this->assertFalse($batchActions['edit']->vars['confirmation']);
        $this->assertFalse($batchActions['more']->vars['confirmation']);
        $this->assertFalse($view->actions['create']->vars['confirmation']);

        $rowActions = $this->createRowActionViews('delete', FormActionType::class, ['action' => '/products/delete']);

        $this->assertFalse($rowActions[0]->vars['confirmation']);
    }

    public function testSelectAllRequestLoadsEveryMatchingRowWithoutSavingAnything(): void
    {
        $entityManager = $this->createEntityManagerWithArticles(count: 1100);

        $defaultFilterIds = $this->getSelectAllRowIds($entityManager, new Request(), defaultMaximumId: '500');
        $sentFilterIds = $this->getSelectAllRowIds(
            $entityManager,
            new Request(['filter_articles' => ['maximumId' => ['value' => '700']], 'page_articles' => '3']),
            defaultMaximumId: '500',
        );
        $cappedIds = $this->getSelectAllRowIds($entityManager, new Request(), defaultMaximumId: null);

        $selectionLimit = (int) ini_get('max_input_vars') - 50;

        $this->assertSame(range(11, end: 500), $defaultFilterIds);
        $this->assertSame(range(11, end: 700), $sentFilterIds);
        $this->assertCount($selectionLimit + 1, $cappedIds);
    }

    public function testBatchSelectionKeyDiffersPerUserPathAndStartingQuery(): void
    {
        $entityManager = $this->createEntityManagerWithArticles(count: 30);
        $key = $this->generateBatchSelectionKey($entityManager, 'ann', '/articles', minimumId: 10);

        $filteredUrl = '/articles?page_articles=2&sort_articles[id]=desc&filter_articles[maximumId][value]=20&tab=new';
        $filteredKey = $this->generateBatchSelectionKey($entityManager, 'ann', $filteredUrl, minimumId: 10);
        $this->assertSame($key, $filteredKey);

        $otherUserKey = $this->generateBatchSelectionKey($entityManager, 'bob', '/articles', minimumId: 10);
        $this->assertNotSame($key, $otherUserKey);

        $otherPathKey = $this->generateBatchSelectionKey($entityManager, 'ann', '/archive', minimumId: 10);
        $this->assertNotSame($key, $otherPathKey);

        $otherQueryKey = $this->generateBatchSelectionKey($entityManager, 'ann', '/articles', minimumId: 11);
        $this->assertNotSame($key, $otherQueryKey);
    }

    public function testSameNamedConfirmableActionsRunTheirOwnUrl(): void
    {
        $builder = $this->createProductsBuilder(['themes' => ['@KreyuDataTable/theme/bootstrap_5.html.twig']]);
        $createForm = static fn (string $url): ActionBuilderInterface => $builder->createAction(
            'archive',
            FormActionType::class,
            ['action' => $url, 'method' => 'POST'],
        );

        $builder
            ->setAutoAddingBatchCheckboxColumn(false)
            ->addAction('archive', FormActionType::class, ['action' => '/archive-everything', 'method' => 'POST'])
            ->addBatchAction('archive', FormActionType::class, ['action' => '/archive-selected', 'method' => 'POST'])
            ->addBatchAction('assign', DropdownActionType::class, ['actions' => [$createForm('/assign')]])
            ->addBatchAction('unassign', DropdownActionType::class, ['actions' => [$createForm('/unassign')]])
        ;

        $document = new \DOMDocument();
        $document->loadHTML($this->renderDataTable($builder->getDataTable()->createView()), LIBXML_NOERROR);
        $xpath = new \DOMXPath($document);

        $confirmedUrls = [];

        foreach ($xpath->query('//*[@data-bs-toggle="modal"][contains(@data-bs-target, "archive")]') ?: [] as $trigger) {
            $this->assertInstanceOf(\DOMElement::class, $trigger);
            $modalId = substr($trigger->getAttribute('data-bs-target'), offset: 1);

            // like the browser, uses the first element with the id
            $formId = $xpath->evaluate(sprintf('string((//*[@id="%s"])[1]//button[@form]/@form)', $modalId));
            $this->assertIsString($formId);
            $confirmedUrls[] = $xpath->evaluate(sprintf('string((//*[@id="%s"])[1]/@action)', $formId));
        }

        $this->assertSame(['/archive-selected', '/assign', '/unassign'], $confirmedUrls);
    }

    private function generateBatchSelectionKey(
        EntityManagerInterface $entityManager,
        string $userIdentifier,
        string $url,
        int $minimumId,
    ): string {
        $request = Request::create($url);
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $dataTable = $this->createArticlesDataTable(
            $entityManager,
            $this->createStub(PersistenceAdapterInterface::class),
            defaultMaximumId: null,
            minimumId: $minimumId,
        );
        $dataTable->handleRequest($request);

        $token = $this->createStub(TokenInterface::class);
        $token->method('getUserIdentifier')->willReturn($userIdentifier);

        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken($token);

        $urlGenerator = new BatchSelectionUrlGenerator(
            $requestStack,
            $this->createStub(UrlGeneratorInterface::class),
            $tokenStorage,
        );

        return $urlGenerator->generateKey($dataTable->createView());
    }

    private function createEntityManagerWithArticles(int $count): EntityManagerInterface
    {
        $entityManager = TestEntityManagerFactory::create();

        (new SchemaTool($entityManager))->createSchema([$entityManager->getClassMetadata(Article::class)]);

        for ($id = 1; $id <= $count; ++$id) {
            $entityManager->persist(new Article($id, new \DateTimeImmutable('2026-01-01')));
        }

        $entityManager->flush();
        $entityManager->clear();

        return $entityManager;
    }

    /**
     * Opens the page with the given request, then follows its "Select all" URL.
     *
     * @return list<int>
     */
    private function getSelectAllRowIds(
        EntityManagerInterface $entityManager,
        Request $pageRequest,
        ?string $defaultMaximumId,
    ): array {
        $pageRequest->attributes->set('_route', 'articles_index');

        $requestStack = new RequestStack();
        $requestStack->push($pageRequest);

        $routes = new RouteCollection();
        $routes->add('articles_index', new Route('/articles'));

        $selectAllUrlGenerator = new BatchSelectionUrlGenerator(
            $requestStack,
            new UrlGenerator($routes, new RequestContext()),
        );

        $pageAdapter = $this->createStub(PersistenceAdapterInterface::class);
        $pageDataTable = $this->createArticlesDataTable($entityManager, $pageAdapter, $defaultMaximumId);
        $pageDataTable->handleRequest($pageRequest);

        $selectAllUrl = $selectAllUrlGenerator->generate($pageDataTable->createView());
        $this->assertNotNull($selectAllUrl);

        $selectAllAdapter = $this->createMock(PersistenceAdapterInterface::class);
        $selectAllAdapter->expects($this->never())->method('write');

        $dataTable = $this->createArticlesDataTable($entityManager, $selectAllAdapter, $defaultMaximumId);
        $dataTable->handleRequest(Request::create($selectAllUrl.'&sort_articles[id]=asc'));

        $ids = [];

        foreach ($dataTable->createView()->valueRows as $valueRow) {
            $this->assertInstanceOf(Article::class, $valueRow->data);
            $ids[] = $valueRow->data->getId();
        }

        return $ids;
    }

    private function createArticlesDataTable(
        EntityManagerInterface $entityManager,
        PersistenceAdapterInterface $persistenceAdapter,
        ?string $defaultMaximumId,
        int $minimumId = 10,
    ): DataTableInterface {
        self::bootKernel(['debug' => false]);

        $factory = self::getContainer()->get(DataTableFactoryInterface::class);
        $this->assertInstanceOf(DataTableFactoryInterface::class, $factory);

        $queryBuilder = $entityManager
            ->createQueryBuilder()
            ->select('article')
            ->from(Article::class, 'article')
            ->where('article.id > :minimumId')
            ->setParameter('minimumId', $minimumId)
        ;

        $subjectProvider = new StaticPersistenceSubjectProvider();

        $builder = $factory->createNamedBuilder('articles', DataTableType::class, $queryBuilder, [
            'filtration_persistence_enabled' => true,
            'filtration_persistence_adapter' => $persistenceAdapter,
            'filtration_persistence_subject_provider' => $subjectProvider,
            'pagination_persistence_enabled' => true,
            'pagination_persistence_adapter' => $persistenceAdapter,
            'pagination_persistence_subject_provider' => $subjectProvider,
            'sorting_persistence_enabled' => true,
            'sorting_persistence_adapter' => $persistenceAdapter,
            'sorting_persistence_subject_provider' => $subjectProvider,
        ]);
        $builder
            ->addColumn('id', options: ['sort' => true])
            ->addFilter('maximumId', CallbackFilterType::class, [
                'callback' => static function (DoctrineOrmProxyQuery $query, FilterData $data): void {
                    $query
                        ->getQueryBuilder()
                        ->andWhere('article.id <= :maximumId')
                        ->setParameter('maximumId', $data->getValue())
                    ;
                },
            ])
            ->addBatchAction('delete', ButtonActionType::class, ['href' => '/articles/delete'])
        ;

        if ($defaultMaximumId !== null) {
            $builder->setDefaultFiltrationData(new FiltrationData(['maximumId' => new FilterData($defaultMaximumId)]));
        }

        return $builder->getDataTable();
    }

    /**
     * @param class-string<ActionTypeInterface> $actionType
     * @param array<string, mixed> $options
     *
     * @return list<ActionView>
     */
    private function createRowActionViews(string $actionName, string $actionType, array $options): array
    {
        self::bootKernel(['debug' => false]);

        $factory = self::getContainer()->get(DataTableFactoryInterface::class);
        $this->assertInstanceOf(DataTableFactoryInterface::class, $factory);

        $builder = $factory->createNamedBuilder('products', DataTableType::class, new ArrayProxyQuery([
            ['name' => 'Lamp'],
            ['name' => 'Desk'],
        ]));
        $builder
            ->addColumn('name', TextColumnType::class, ['property_path' => '[name]'])
            ->addRowAction($actionName, $actionType, $options)
        ;

        $actionViews = [];

        foreach ($builder->getDataTable()->createView()->valueRows as $valueRow) {
            /** @var array<string, ActionView> $rowActionViews */
            $rowActionViews = $valueRow[DataTableBuilderInterface::ACTIONS_COLUMN_NAME]->vars['actions'];
            $actionViews[] = $rowActionViews[$actionName];
        }

        return $actionViews;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return DataTableBuilderInterface<mixed>
     */
    private function createProductsBuilder(array $options): DataTableBuilderInterface
    {
        self::bootKernel(['debug' => false]);

        $factory = self::getContainer()->get(DataTableFactoryInterface::class);
        $this->assertInstanceOf(DataTableFactoryInterface::class, $factory);

        $builder = $factory->createNamedBuilder(
            'products',
            DataTableType::class,
            new ArrayProxyQuery([['name' => 'Lamp']]),
            $options,
        );
        $builder->addColumn('name', TextColumnType::class, ['property_path' => '[name]']);

        return $builder;
    }

    private function renderDataTable(DataTableView $view): string
    {
        $requestStack = self::getContainer()->get('request_stack');
        $this->assertInstanceOf(RequestStack::class, $requestStack);
        $requestStack->push(new Request());

        $twig = self::getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);

        return $twig->createTemplate('{{ data_table(view) }}')->render(['view' => $view]);
    }

    /**
     * @param array<string, mixed> $dataTableConfig
     */
    private function compileContainerWithoutRemovingServices(array $dataTableConfig = []): ContainerBuilder
    {
        $kernel = new DataTableTestKernel('test', false, $dataTableConfig);

        $buildContainer = \Closure::bind(
            function (): ContainerBuilder {
                $this->initializeBundles();

                return $this->buildContainer();
            },
            $kernel,
            DataTableTestKernel::class,
        );

        /** @var ContainerBuilder $container */
        $container = $buildContainer();
        $container->getCompilerPassConfig()->setRemovingPasses([]);
        $container->getCompilerPassConfig()->setAfterRemovingPasses([]);
        $container->compile();

        return $container;
    }
}
