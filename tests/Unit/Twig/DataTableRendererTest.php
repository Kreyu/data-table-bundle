<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Twig;

use Kreyu\Bundle\DataTableBundle\Action\BatchSelectionUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnSortUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataCollector\DataTableDataCollector;
use Kreyu\Bundle\DataTableBundle\DataCollector\DataTableDataExtractor;
use Kreyu\Bundle\DataTableBundle\DataCollector\Proxy\ColumnTemplateResolverDataCollectorProxy;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Filter\FilterClearUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\HeaderRowView;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolver;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolver;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolverInterface;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableExtension;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableRenderer;
use Kreyu\Bundle\DataTableBundle\Twig\TemplateExtendsChain;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\FormExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Extra\Intl\IntlExtension;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;

class DataTableRendererTest extends TestCase
{
    private const BASE_THEME = '@KreyuDataTable/theme/base.html.twig';
    private const BOOTSTRAP_5_THEME = '@KreyuDataTable/theme/bootstrap_5.html.twig';
    private const TABLER_THEME = '@KreyuDataTable/theme/tabler.html.twig';
    private const DAISYUI_THEME = '@KreyuDataTable/theme/daisyui.html.twig';
    private const NUMBER_TEMPLATE = '@KreyuDataTable/column/number.html.twig';
    private const WEIGHT_TEMPLATE = 'data_table/column/weight.html.twig';

    public function testSetDataTableThemes(): void
    {
        $view = new DataTableView();
        $view->vars['themes'] = ['foo'];

        $this->createRenderer()->setDataTableThemes($view, ['bar']);

        $this->assertEquals(['foo', 'bar'], $view->vars['themes']);
    }

    public function testSetDataTableThemesWithOnlyKeepsBaseTheme(): void
    {
        $view = new DataTableView();
        $view->vars['themes'] = ['foo'];

        $this->createRenderer()->setDataTableThemes($view, ['bar'], true);

        $this->assertEquals([self::BASE_THEME, 'bar'], $view->vars['themes']);
    }

    public function testRenderThemeBlockRendersLastOccurrence(): void
    {
        $environment = new Environment(new ArrayLoader([
            'base.html.twig' => '',
            // Defines the block first.
            'bootstrap_5.html.twig' => <<<TWIG
                    {% block content -%}
                        Hello from bootstrap_5.html.twig
                    {%- endblock %}
                TWIG,
            // Defines the block second, so it overrides bootstrap_5.html.twig.
            'tabler.html.twig' => <<<TWIG
                    {% block content -%}
                        Hello from tabler.html.twig
                    {%- endblock %}
                TWIG,
        ]));

        $dataTable = new DataTableView();
        $dataTable->vars['themes'] = ['base.html.twig', 'bootstrap_5.html.twig', 'tabler.html.twig'];

        $html = $this->createRenderer()->renderThemeBlock(
            environment: $environment,
            context: [],
            dataTable: $dataTable,
            blockName: 'content',
        );

        $this->assertSame('Hello from tabler.html.twig', $html);
    }

    public function testRenderThemeBlockThrowsExceptionOnMissingBlock(): void
    {
        $environment = new Environment(new ArrayLoader([
            'base.html.twig' => '',
            'bootstrap_5.html.twig' => '',
            'tabler.html.twig' => '',
        ]));

        $dataTable = new DataTableView();
        $dataTable->vars['themes'] = ['base.html.twig', 'bootstrap_5.html.twig', 'tabler.html.twig'];

        $this->expectExceptionObject(new RuntimeError(
            'Block "content" does not exist in any configured data table theme: "base.html.twig", "bootstrap_5.html.twig", "tabler.html.twig".',
        ));

        $this->createRenderer()->renderThemeBlock(
            environment: $environment,
            context: [],
            dataTable: $dataTable,
            blockName: 'content',
        );
    }

    public function testRenderThemeBlockPassesContext(): void
    {
        $environment = new Environment(new ArrayLoader([
            'base.html.twig' => <<<TWIG
                    {% block content -%}
                        {{ label }}
                    {%- endblock %}
                TWIG,
        ]));

        $dataTable = new DataTableView();
        $dataTable->vars['themes'] = ['base.html.twig'];

        $html = $this->createRenderer()->renderThemeBlock(
            environment: $environment,
            context: ['label' => 'Hello World'],
            dataTable: $dataTable,
            blockName: 'content',
        );

        $this->assertSame('Hello World', $html);
    }

    public function testRenderThemeBlockWithResetAttr(): void
    {
        $environment = new Environment(new ArrayLoader([
            'base.html.twig' => <<<TWIG
                    {% block content -%}
                        {{ attr.label ?? 'n/a' }}
                    {%- endblock %}
                TWIG,
        ]));

        $dataTable = new DataTableView();
        $dataTable->vars['themes'] = ['base.html.twig'];

        $html = $this->createRenderer()->renderThemeBlock(
            environment: $environment,
            context: ['label' => 'Hello World'],
            dataTable: $dataTable,
            blockName: 'content',
            resetAttr: true,
        );

        $this->assertSame('n/a', $html);
    }

    public function testRenderThemeBlockRendersIconThemeListedBeforeThemeExtendingShippedTheme(): void
    {
        $environment = $this->createColumnEnvironment([
            'app_theme.html.twig' => "{% extends '@KreyuDataTable/theme/bootstrap_5.html.twig' %}",
        ]);

        $dataTable = $this->createDataTableView([
            self::BOOTSTRAP_5_THEME,
            '@KreyuDataTable/theme/bootstrap_icons_webfont.html.twig',
            'app_theme.html.twig',
        ]);

        $html = $this->getRenderer($environment)->renderThemeBlock(
            environment: $environment,
            context: ['icon' => 'check'],
            dataTable: $dataTable,
            blockName: 'icon',
        );

        $this->assertStringContainsString('bi bi-check', $html);
    }

    public function testRenderThemeBlockLetsLaterThemeWithoutExtendsOverrideBlockRenderedByBase(): void
    {
        $environment = $this->createColumnEnvironment([
            'partial_theme.html.twig' => '{% block table_body_row_no_results %}<tr><td>Nothing here</td></tr>{% endblock %}',
        ]);

        $dataTable = $this->createDataTableView([self::BASE_THEME, 'partial_theme.html.twig']);

        $html = $this->getRenderer($environment)->renderThemeBlock(
            environment: $environment,
            context: ['value_rows' => []],
            dataTable: $dataTable,
            blockName: 'table_body',
        );

        $this->assertSame('<tbody><tr><td>Nothing here</td></tr></tbody>', $this->normalizeHtml($html));
    }

    public function testRenderColumnHeaderWithTemplateOverridingHeader(): void
    {
        $environment = $this->createColumnEnvironment([
            'theme.html.twig' => '{% block column_header %}<th>{{ label }}</th>{% endblock %}',
            'data_table/column/upper.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/column.html.twig' %}

                {% block header %}{% with { label: label|upper } %}{{ parent() }}{% endwith %}{% endblock %}
                TWIG,
        ]);

        $view = new ColumnHeaderView(new HeaderRowView($this->createDataTableView(['theme.html.twig'])));
        $view->vars = [
            'name' => 'name',
            'label' => 'Name',
            'template' => 'data_table/column/upper.html.twig',
            'data_table' => $view->getDataTable(),
        ];

        $html = $this->getRenderer($environment)->renderColumnHeader($environment, $view);

        $this->assertSame('<th>NAME</th>', $this->normalizeHtml($html));
    }

    public function testBuiltInTemplateLooksInAppThemeCopyThenBundleThemeCopyThenBundleFile(): void
    {
        $appCopyEnvironment = $this->createColumnEnvironment([
            'data_table/theme/bootstrap_5/column/number.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/number.html.twig' %}

                {% block value %}<i>{{ parent() }}</i>{% endblock %}
                TWIG,
        ]);

        $bundleEnvironment = $this->createColumnEnvironment([]);

        $this->assertSame(
            '<i><div class="text-end"><span>12.50</span></div></i>',
            $this->renderColumnValue($appCopyEnvironment, [self::BOOTSTRAP_5_THEME], self::NUMBER_TEMPLATE),
        );
        $this->assertSame(
            '<div class="text-end"><span>12.50</span></div>',
            $this->renderColumnValue($bundleEnvironment, [self::TABLER_THEME], self::NUMBER_TEMPLATE),
        );
        $this->assertSame(
            '<span>12.50</span>',
            $this->renderColumnValue($bundleEnvironment, [self::BASE_THEME], self::NUMBER_TEMPLATE),
        );
    }

    public function testNativeBundleTemplateSkipsThemeCopies(): void
    {
        $environment = $this->createColumnEnvironment([]);

        $this->assertSame(
            '<span>12.50</span>',
            $this->renderColumnValue(
                $environment,
                [self::BOOTSTRAP_5_THEME],
                '@!KreyuDataTable/column/number.html.twig',
            ),
        );
    }

    public function testAppTemplateLooksInAppThemeCopyAndNeverInBundleCopies(): void
    {
        $environment = $this->createColumnEnvironment([
            'data_table/column/number.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/column.html.twig' %}

                {% block value %}<b>{{ value }}</b>{% endblock %}
                TWIG,
            self::WEIGHT_TEMPLATE => <<<'TWIG'
                {% extends '@KreyuDataTable/column/column.html.twig' %}

                {% block value %}<b>{{ value }} kg</b>{% endblock %}
                TWIG,
            'data_table/theme/daisyui/column/weight.html.twig' => <<<'TWIG'
                {% extends 'data_table/column/weight.html.twig' %}

                {% block value %}<u>{{ parent() }}</u>{% endblock %}
                TWIG,
        ]);

        $this->assertSame(
            '<b>12.5</b>',
            $this->renderColumnValue($environment, [self::BOOTSTRAP_5_THEME], 'data_table/column/number.html.twig'),
        );
        $this->assertSame(
            '<u><b>12.5 kg</b></u>',
            $this->renderColumnValue($environment, [self::DAISYUI_THEME], self::WEIGHT_TEMPLATE),
        );
    }

    public function testColumnTemplateInSubdirectoryResolvesThemeCopy(): void
    {
        $environment = $this->createColumnEnvironment([
            'data_table/column/admin/weight.html.twig' => '{% block value %}<b>{{ value }}</b>{% endblock %}',
            'data_table/theme/bootstrap_5/column/admin/weight.html.twig' => '{% block value %}<i>{{ value }}</i>{% endblock %}',
        ]);

        $this->assertSame(
            '<i>12.5</i>',
            $this->renderColumnValue(
                $environment,
                [self::BOOTSTRAP_5_THEME],
                'data_table/column/admin/weight.html.twig',
            ),
        );
    }

    public function testMissingColumnTemplateThrowsWithLookedInPaths(): void
    {
        $environment = $this->createColumnEnvironment([]);

        $this->expectExceptionObject(new LoaderError(
            'Template "data_table/column/weight.html.twig" of column "weight" was not found. Looked in: "data_table/theme/bootstrap_5/column/weight.html.twig", "data_table/theme/base/column/weight.html.twig", "data_table/column/weight.html.twig".',
        ));

        $this->renderColumnValue($environment, [self::BOOTSTRAP_5_THEME], self::WEIGHT_TEMPLATE);
    }

    public function testAppTemplateExtendingBuiltInTemplateRendersCopyOfTheTablesTheme(): void
    {
        $environment = $this->createColumnEnvironment([
            self::WEIGHT_TEMPLATE => <<<'TWIG'
                {% extends '@KreyuDataTable/column/number.html.twig' %}

                {% block value %}<b>{{ parent() }} kg</b>{% endblock %}
                TWIG,
        ]);

        $this->assertSame(
            "<b><div class=\"text-end\"><span>12.50</span></div>\n kg</b>",
            $this->renderColumnValue($environment, [self::BOOTSTRAP_5_THEME], self::WEIGHT_TEMPLATE),
        );
        $this->assertSame(
            '<b><span>12.50</span> kg</b>',
            $this->renderColumnValue($environment, [self::BASE_THEME], self::WEIGHT_TEMPLATE),
        );
    }

    public function testAppThemeCopiesExtendingBuiltInTemplateChain(): void
    {
        $environment = $this->createColumnEnvironment([
            'data_table/theme/acme.html.twig' => "{% extends '@KreyuDataTable/theme/bootstrap_5.html.twig' %}",
            'data_table/theme/acme/column/number.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/number.html.twig' %}

                {% block value %}<u>{{ parent() }}</u>{% endblock %}
                TWIG,
            'data_table/theme/bootstrap_5/column/number.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/number.html.twig' %}

                {% block value %}<i>{{ parent() }}</i>{% endblock %}
                TWIG,
        ]);

        $this->assertSame(
            '<u><i><div class="text-end"><span>12.50</span></div></i></u>',
            $this->renderColumnValue($environment, ['data_table/theme/acme.html.twig'], self::NUMBER_TEMPLATE),
        );
    }

    public function testEmbeddedBuiltInTemplateRendersCopyOfTheTablesTheme(): void
    {
        $environment = $this->createColumnEnvironment([
            self::WEIGHT_TEMPLATE => <<<'TWIG'
                {% extends '@KreyuDataTable/column/column.html.twig' %}

                {% block value %}{% embed '@KreyuDataTable/column/number.html.twig' %}{% block header '' %}{% endembed %}{% endblock %}
                TWIG,
        ]);

        $this->assertSame(
            '<div class="text-end"><span>12.50</span></div>',
            $this->renderColumnValue($environment, [self::BOOTSTRAP_5_THEME], self::WEIGHT_TEMPLATE),
        );
    }

    public function testAppTemplateOutsideDataTableExtendsTheNamedTemplate(): void
    {
        $environment = $this->createColumnEnvironment([
            self::WEIGHT_TEMPLATE => <<<'TWIG'
                {% extends '@KreyuDataTable/column/number.html.twig' %}

                {% block value %}<b>{{ parent() }} kg</b>{% endblock %}
                TWIG,
        ]);

        $view = new ColumnValueView(new ValueRowView($this->createDataTableView([self::BOOTSTRAP_5_THEME]), 0, null));
        $context = $this->createColumnValueVars($view, self::WEIGHT_TEMPLATE);
        unset($context['data_table']);

        $html = $environment->load(self::WEIGHT_TEMPLATE)->renderBlock('value', $context);

        $this->assertSame('<b><span>12.50</span> kg</b>', $this->normalizeHtml($html));
    }

    public function testCustomTemplateDirectory(): void
    {
        $environment = $this->createColumnEnvironment(
            templates: [
                'admin/tables/column/weight.html.twig' => '{% block value %}<b>{{ value }}</b>{% endblock %}',
                'admin/tables/theme/acme.html.twig' => '',
                'admin/tables/theme/acme/column/weight.html.twig' => '{% block value %}<i>{{ value }}</i>{% endblock %}',
            ],
            templateDirectory: 'admin/tables',
        );

        $this->assertSame(
            '<i>12.5</i>',
            $this->renderColumnValue(
                $environment,
                [self::BASE_THEME, 'admin/tables/theme/acme.html.twig'],
                'admin/tables/column/weight.html.twig',
            ),
        );
    }

    public function testProfilerWarnsWhenColumnTemplateExtendsCopyOfAnotherTheme(): void
    {
        $dataCollector = new DataTableDataCollector(new DataTableDataExtractor());
        $templateExtendsChain = new TemplateExtendsChain();
        $resolver = new ColumnTemplateResolverDataCollectorProxy(
            new ColumnTemplateResolver($templateExtendsChain),
            $dataCollector,
            $templateExtendsChain,
        );

        $environment = $this->createColumnEnvironment(
            templates: [
                self::WEIGHT_TEMPLATE => "{% extends '@KreyuDataTable/theme/bootstrap_5/column/number.html.twig' %}",
            ],
            resolver: $resolver,
        );

        $dataTable = $this->createDataTableView([self::DAISYUI_THEME]);
        $dataTable->vars['name'] = 'products';

        $view = new ColumnValueView(new ValueRowView($dataTable, 0, null));
        $view->vars = $this->createColumnValueVars($view, self::WEIGHT_TEMPLATE);

        $resolver->resolve($environment, $view);

        $this->assertSame(
            [
                [
                    'column' => 'weight',
                    'message' => 'Column "weight" renders "data_table/column/weight.html.twig", which extends "@KreyuDataTable/theme/bootstrap_5/column/number.html.twig", so "@KreyuDataTable/theme/daisyui/column/number.html.twig" is skipped.',
                    'fixes' => [
                        'In "data_table/column/weight.html.twig", extend "@KreyuDataTable/column/number.html.twig" instead. It renders the copy of the table\'s theme.',
                    ],
                ],
            ],
            $dataCollector->getData()['products']['column_template_warnings'] ?? null,
        );
    }

    private function createRenderer(
        ColumnTemplateResolverInterface $resolver = new ColumnTemplateResolver(new TemplateExtendsChain()),
    ): DataTableRenderer {
        return new DataTableRenderer(
            $this->createStub(ColumnSortUrlGeneratorInterface::class),
            $this->createStub(FilterClearUrlGeneratorInterface::class),
            $this->createStub(PaginationUrlGeneratorInterface::class),
            $resolver,
        );
    }

    /**
     * @param array<string, string> $templates
     */
    private function createColumnEnvironment(
        array $templates,
        string $templateDirectory = 'data_table',
        ?ColumnTemplateResolverInterface $resolver = null,
    ): Environment {
        $resolver ??= new ColumnTemplateResolver(new TemplateExtendsChain(), $templateDirectory);

        $bundleLoader = new FilesystemLoader();
        $bundleLoader->addPath(dirname(__DIR__, levels: 3).'/src/Resources/views', 'KreyuDataTable');
        $bundleLoader->addPath(dirname(__DIR__, levels: 3).'/src/Resources/views', '!KreyuDataTable');

        $environment = new Environment(new ChainLoader([new ArrayLoader($templates), $bundleLoader]));
        $environment->addExtension(new TranslationExtension());
        $environment->addExtension(new FormExtension());
        $environment->addExtension(new IntlExtension());
        $environment->addExtension(new DataTableExtension(
            $this->createRenderer($resolver),
            new UrlQueryParametersResolver(new RequestStack()),
            $resolver,
            $this->createStub(BatchSelectionUrlGeneratorInterface::class),
        ));

        return $environment;
    }

    private function getRenderer(Environment $environment): DataTableRenderer
    {
        $renderer = $environment->getExtension(DataTableExtension::class)->getRenderer();
        $this->assertInstanceOf(DataTableRenderer::class, $renderer);

        return $renderer;
    }

    /**
     * @param list<string> $themes
     */
    private function renderColumnValue(Environment $environment, array $themes, string $template): string
    {
        $view = new ColumnValueView(new ValueRowView($this->createDataTableView($themes), 0, null));
        $view->vars = $this->createColumnValueVars($view, $template);

        return $this->normalizeHtml($this->getRenderer($environment)->renderColumnValue($environment, $view));
    }

    /**
     * @param list<string> $themes
     */
    private function createDataTableView(array $themes): DataTableView
    {
        $dataTable = new DataTableView();
        $dataTable->vars['themes'] = $themes;

        return $dataTable;
    }

    /**
     * @return array<string, mixed>
     */
    private function createColumnValueVars(ColumnValueView $view, string $template): array
    {
        return [
            'name' => 'weight',
            'value' => 12.5,
            'attr' => [],
            'translatable' => false,
            'use_intl_formatter' => true,
            'intl_formatter_options' => ['attrs' => ['fraction_digit' => 2], 'style' => 'decimal'],
            'template' => $template,
            'data_table' => $view->getDataTable(),
        ];
    }

    private function normalizeHtml(string $html): string
    {
        return (string) preg_replace('/>\s+</', replacement: '><', subject: trim($html));
    }
}
