<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Twig;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnSortUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\DependencyInjection\Configuration;
use Kreyu\Bundle\DataTableBundle\Filter\FilterClearUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\HeaderRowView;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolver;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolver;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableExtension;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableRenderer;
use Kreyu\Bundle\DataTableBundle\Twig\TemplateExtendsChain;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\FormExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\Config\Definition\Processor;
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
    public function testSetDataTableThemes(): void
    {
        $view = new DataTableView();
        $view->vars['themes'] = ['foo'];

        $this->createRenderer()->setDataTableThemes($view, ['bar']);

        $this->assertEquals(['foo', 'bar'], $view->vars['themes']);
    }

    public function testSetDataTableThemesWithOnly(): void
    {
        $view = new DataTableView();
        $view->vars['themes'] = ['foo'];

        $this->createRenderer()->setDataTableThemes($view, ['bar'], true);

        $this->assertEquals(['bar'], $view->vars['themes']);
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
        $renderer = $this->createRenderer();

        $environment = $this->createColumnEnvironment($renderer, [
            'app_theme.html.twig' => "{% extends '@KreyuDataTable/themes/bootstrap_5.html.twig' %}",
        ]);

        $dataTable = $this->createDataTableView([
            '@KreyuDataTable/themes/bootstrap_5.html.twig',
            '@KreyuDataTable/themes/bootstrap_icons_webfont.html.twig',
            'app_theme.html.twig',
        ]);

        $html = $renderer->renderThemeBlock(
            environment: $environment,
            context: ['icon' => 'check'],
            dataTable: $dataTable,
            blockName: 'icon',
        );

        $this->assertStringContainsString('bi bi-check', $html);
    }

    public function testRenderThemeBlockLetsLaterThemeWithoutExtendsOverrideBlockRenderedByBase(): void
    {
        $renderer = $this->createRenderer();

        $environment = $this->createColumnEnvironment($renderer, [
            'partial_theme.html.twig' => '{% block table_body_row_no_results %}<tr><td>Nothing here</td></tr>{% endblock %}',
        ]);

        $dataTable = $this->createDataTableView([
            '@KreyuDataTable/themes/base.html.twig',
            'partial_theme.html.twig',
        ]);

        $html = $renderer->renderThemeBlock(
            environment: $environment,
            context: ['value_rows' => []],
            dataTable: $dataTable,
            blockName: 'table_body',
        );

        $this->assertSame('<tbody><tr><td>Nothing here</td></tr></tbody>', $this->normalizeHtml($html));
    }

    public function testRenderColumnValueWithTemplateExtendingNumberTemplate(): void
    {
        $renderer = $this->createRenderer();

        $environment = $this->createColumnEnvironment($renderer, [
            'theme.html.twig' => '',
            'column/weight.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/number.html.twig' %}

                {% block value %}<b>{{ parent() }} kg</b>{% endblock %}
                TWIG,
        ]);

        $view = new ColumnValueView(new ValueRowView($this->createDataTableView(['theme.html.twig']), 0, null));
        $view->vars = $this->createColumnValueVars($view, 'column/weight.html.twig', 12.5);

        $html = $renderer->renderColumnValue($environment, $view);

        $this->assertSame('<b><span>12.50</span> kg</b>', $this->normalizeHtml($html));
    }

    public function testRenderColumnHeaderWithTemplateOverridingHeader(): void
    {
        $renderer = $this->createRenderer();

        $environment = $this->createColumnEnvironment($renderer, [
            'theme.html.twig' => '{% block column_header %}<th>{{ label }}</th>{% endblock %}',
            'column/upper.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/column.html.twig' %}

                {% block header %}{% with { label: label|upper } %}{{ parent() }}{% endwith %}{% endblock %}
                TWIG,
        ]);

        $view = new ColumnHeaderView(new HeaderRowView($this->createDataTableView(['theme.html.twig'])));
        $view->vars = [
            'label' => 'Name',
            'template' => 'column/upper.html.twig',
            'data_table' => $view->getDataTable(),
        ];

        $html = $renderer->renderColumnHeader($environment, $view);

        $this->assertSame('<th>NAME</th>', $this->normalizeHtml($html));
    }

    public function testRenderColumnValueWithThemedTemplateFromDataTableThemes(): void
    {
        $renderer = $this->createRenderer([
            'parent_theme.html.twig' => ['parent_theme/column'],
            'child_theme.html.twig' => ['child_theme/column'],
        ]);

        $environment = $this->createColumnEnvironment($renderer, [
            'parent_theme.html.twig' => '',
            'child_theme.html.twig' => "{% extends 'parent_theme.html.twig' %}",
            'parent_theme/column/number.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/number.html.twig' %}

                {% block value %}<i>{{ parent() }}</i>{% endblock %}
                TWIG,
            'parent_theme/column/text.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/text.html.twig' %}

                {% block value %}<u>{{ parent() }}</u>{% endblock %}
                TWIG,
            'child_theme/column/text.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/text.html.twig' %}

                {% block value %}<s>{{ parent() }}</s>{% endblock %}
                TWIG,
        ]);

        $dataTable = $this->createDataTableView(['child_theme.html.twig']);

        $numberView = new ColumnValueView(new ValueRowView($dataTable, 0, null));
        $numberView->vars = $this->createColumnValueVars($numberView, '@KreyuDataTable/column/number.html.twig', 12.5);

        $textView = new ColumnValueView(new ValueRowView($dataTable, 0, null));
        $textView->vars = $this->createColumnValueVars($textView, '@KreyuDataTable/column/text.html.twig', 'Foo');

        $numberHtml = $renderer->renderColumnValue($environment, $numberView);
        $textHtml = $renderer->renderColumnValue($environment, $textView);

        $this->assertSame('<i><span>12.50</span></i>', $this->normalizeHtml($numberHtml));
        $this->assertSame('<s><span>Foo</span></s>', $this->normalizeHtml($textHtml));
    }

    public function testGetTemplatePathsFollowsThemeExtendsChain(): void
    {
        $processedConfig = (new Processor())->processConfiguration(new Configuration(), [[
            'column_template_paths' => [
                'app_theme.html.twig' => ['app/column'],
                '@KreyuDataTable/themes/bootstrap_5.html.twig' => ['app/bootstrap_5_column'],
            ],
        ]]);

        /** @var array<string, list<string>> $columnTemplatePaths */
        $columnTemplatePaths = $processedConfig['column_template_paths'];

        $resolver = new ColumnTemplateResolver(new TemplateExtendsChain(), $columnTemplatePaths);

        $environment = $this->createColumnEnvironment($this->createRenderer(), [
            'app_theme.html.twig' => "{% extends '@KreyuDataTable/themes/tabler.html.twig' %}",
        ]);

        $this->assertSame(
            [
                'app/column',
                '@KreyuDataTable/themes/tabler/column',
                'app/bootstrap_5_column',
                '@KreyuDataTable/themes/bootstrap_5/column',
            ],
            $resolver->getTemplatePaths($environment, ['app_theme.html.twig']),
        );
    }

    public function testRenderColumnValueKeepsTemplateNamedLikeThemedBundleTemplate(): void
    {
        $renderer = $this->createRenderer([
            'theme.html.twig' => ['theme/column'],
        ]);

        $environment = $this->createColumnEnvironment($renderer, [
            'theme.html.twig' => '',
            'theme/column/number.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/number.html.twig' %}

                {% block value %}<i>{{ parent() }}</i>{% endblock %}
                TWIG,
            'app/number.html.twig' => <<<'TWIG'
                {% extends '@KreyuDataTable/column/number.html.twig' %}

                {% block value %}<b>{{ parent() }}</b>{% endblock %}
                TWIG,
        ]);

        $dataTable = $this->createDataTableView(['theme.html.twig']);

        $appView = new ColumnValueView(new ValueRowView($dataTable, 0, null));
        $appView->vars = $this->createColumnValueVars($appView, 'app/number.html.twig', 12.5);

        $bundleView = new ColumnValueView(new ValueRowView($dataTable, 0, null));
        $bundleView->vars = $this->createColumnValueVars($bundleView, '@KreyuDataTable/column/number.html.twig', 12.5);

        $appHtml = $renderer->renderColumnValue($environment, $appView);
        $bundleHtml = $renderer->renderColumnValue($environment, $bundleView);

        $this->assertSame('<b><span>12.50</span></b>', $this->normalizeHtml($appHtml));
        $this->assertSame('<i><span>12.50</span></i>', $this->normalizeHtml($bundleHtml));
    }

    public function testResolveShortNameFromAppPathConfiguredForBaseTheme(): void
    {
        $resolver = $this->createConfiguredResolver([
            '@KreyuDataTable/themes/base.html.twig' => ['app/column'],
        ]);

        $environment = $this->createColumnEnvironment($this->createRenderer(), [
            'app/column/weight.html.twig' => "{% extends '@KreyuDataTable/column/number.html.twig' %}",
        ]);

        $view = $this->createShortNameColumnView(['@KreyuDataTable/themes/tabler.html.twig'], 'weight');

        $this->assertSame('app/column/weight.html.twig', $resolver->resolve($environment, $view));
    }

    public function testResolveShortNamePrefersThemedCopy(): void
    {
        $resolver = $this->createConfiguredResolver([
            '@KreyuDataTable/themes/base.html.twig' => ['app/column'],
        ]);

        $environment = $this->createColumnEnvironment($this->createRenderer(), [
            'app/column/number.html.twig' => "{% extends '@KreyuDataTable/column/number.html.twig' %}",
        ]);

        $view = $this->createShortNameColumnView(['@KreyuDataTable/themes/bootstrap_5.html.twig'], 'number');

        $this->assertSame(
            '@KreyuDataTable/themes/bootstrap_5/column/number.html.twig',
            $resolver->resolve($environment, $view),
        );
    }

    public function testResolveShortNameWithoutConfiguredAppPathThrowsWithTriedPaths(): void
    {
        $resolver = $this->createConfiguredResolver([]);

        $environment = $this->createColumnEnvironment($this->createRenderer(), [
            'app/column/weight.html.twig' => "{% extends '@KreyuDataTable/column/number.html.twig' %}",
        ]);

        $view = $this->createShortNameColumnView(['@KreyuDataTable/themes/bootstrap_5.html.twig'], 'weight');

        $this->expectExceptionObject(new LoaderError(
            'Template "weight" of column "shipping_weight" was not found. Tried "@KreyuDataTable/themes/bootstrap_5/column/weight.html.twig", "@KreyuDataTable/column/weight.html.twig". Add your template directory to "kreyu_data_table.column_template_paths", or pass the template\'s full path.',
        ));

        $resolver->resolve($environment, $view);
    }

    /**
     * @param array<string, list<string>> $appColumnTemplatePaths
     */
    private function createConfiguredResolver(array $appColumnTemplatePaths): ColumnTemplateResolver
    {
        $processedConfig = (new Processor())->processConfiguration(new Configuration(), [[
            'column_template_paths' => $appColumnTemplatePaths,
        ]]);

        /** @var array<string, list<string>> $columnTemplatePaths */
        $columnTemplatePaths = $processedConfig['column_template_paths'];

        return new ColumnTemplateResolver(new TemplateExtendsChain(), $columnTemplatePaths);
    }

    /**
     * @param list<string> $themes
     */
    private function createShortNameColumnView(array $themes, string $template): ColumnValueView
    {
        $view = new ColumnValueView(new ValueRowView($this->createDataTableView($themes), 0, null));
        $view->vars = ['name' => 'shipping_weight', 'template' => $template];

        return $view;
    }

    /**
     * @param array<string, list<string>> $columnTemplatePaths
     */
    private function createRenderer(array $columnTemplatePaths = []): DataTableRenderer
    {
        return new DataTableRenderer(
            $this->createStub(ColumnSortUrlGeneratorInterface::class),
            $this->createStub(FilterClearUrlGeneratorInterface::class),
            $this->createStub(PaginationUrlGeneratorInterface::class),
            new ColumnTemplateResolver(new TemplateExtendsChain(), $columnTemplatePaths),
        );
    }

    /**
     * @param array<string, string> $templates
     */
    private function createColumnEnvironment(DataTableRenderer $renderer, array $templates): Environment
    {
        $bundleLoader = new FilesystemLoader();
        $bundleLoader->addPath(dirname(__DIR__, levels: 3).'/src/Resources/views', 'KreyuDataTable');

        $environment = new Environment(new ChainLoader([new ArrayLoader($templates), $bundleLoader]));
        $environment->addExtension(new TranslationExtension());
        $environment->addExtension(new FormExtension());
        $environment->addExtension(new IntlExtension());
        $environment->addExtension(
            new DataTableExtension($renderer, new UrlQueryParametersResolver(new RequestStack())),
        );

        return $environment;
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
    private function createColumnValueVars(ColumnValueView $view, string $template, mixed $value): array
    {
        return [
            'value' => $value,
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
