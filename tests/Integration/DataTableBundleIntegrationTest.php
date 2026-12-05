<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Integration;

use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Action\Type\ActionTypeInterface;
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;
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
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmResultSetFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmResultSetFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\DependencyInjection\Configuration;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Type\CallbackFilterType;
use Kreyu\Bundle\DataTableBundle\Persistence\ChainPersistenceClearer;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceClearerInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationColumnData;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationData;
use Kreyu\Bundle\DataTableBundle\Query\ArrayProxyQuery;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Request\HttpFoundationRequestHandler;
use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormErrorIterator;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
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

    public function testModalActionSizeReachesTheView(): void
    {
        $actionViews = $this->createRowActionViews('details', ModalActionType::class, [
            'href' => '/products/details',
            'size' => 'xl',
        ]);

        $this->assertSame('xl', $actionViews[0]->vars['size']);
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
