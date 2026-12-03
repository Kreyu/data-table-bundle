<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnSortUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Filter\FilterClearUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use Kreyu\Bundle\DataTableBundle\HeaderRowView;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationView;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Twig\Environment;
use Twig\Error\Error as TwigException;
use Twig\Error\RuntimeError;

class DataTableRenderer implements DataTableRendererInterface
{
    public function __construct(
        private readonly ColumnSortUrlGeneratorInterface $columnSortUrlGenerator,
        private readonly FilterClearUrlGeneratorInterface $filterClearUrlGenerator,
        private readonly PaginationUrlGeneratorInterface $paginationUrlGenerator,
        private readonly ColumnTemplateResolverInterface $columnTemplateResolver,
    ) {}

    /**
     * @param list<string> $themes
     */
    public function setDataTableThemes(DataTableView $view, array $themes, bool $only = false): void
    {
        if ($only) {
            $view->vars['themes'] = $themes;

            return;
        }

        /** @var list<string> $currentThemes */
        $currentThemes = $view->vars['themes'];

        $view->vars['themes'] = [...$currentThemes, ...$themes];
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderDataTable(Environment $environment, DataTableView $view, array $variables = []): string
    {
        return $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $this->getDecoratedDataTable($view, $variables),
            blockName: 'kreyu_data_table',
        );
    }

    /**
     * @param array<string, mixed> $dataTableVariables
     * @param array<string, mixed> $formVariables
     *
     * @throws TwigException|\Throwable
     *
     * @deprecated The "data_table_form_aware" function is deprecated. Instead of wrapping the data table with form, reference it by using the "form" HTML attribute.
     */
    public function renderDataTableFormAware(
        Environment $environment,
        DataTableView $view,
        FormView $formView,
        array $dataTableVariables = [],
        array $formVariables = [],
    ): string {
        return $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $dataTableVariables, [
                'form' => $formView,
                'form_variables' => $formVariables,
            ]),
            dataTable: $this->getDecoratedDataTable($view, $dataTableVariables),
            blockName: 'kreyu_data_table_form_aware',
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderDataTableTable(Environment $environment, DataTableView $view, array $variables = []): string
    {
        return $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $this->getDecoratedDataTable($view, $variables),
            blockName: 'kreyu_data_table_table',
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderDataTableActionBar(
        Environment $environment,
        DataTableView $view,
        array $variables = [],
    ): string {
        return $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $this->getDecoratedDataTable($view, $variables),
            blockName: 'kreyu_data_table_action_bar',
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderHeaderRow(Environment $environment, HeaderRowView $view, array $variables = []): string
    {
        return $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $this->getDecoratedDataTable($view->parent, $variables),
            blockName: 'kreyu_data_table_header_row',
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderValueRow(Environment $environment, ValueRowView $view, array $variables = []): string
    {
        return $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $this->getDecoratedDataTable($view->parent, $variables),
            blockName: 'kreyu_data_table_value_row',
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderColumnLabel(Environment $environment, ColumnHeaderView $view, array $variables = []): string
    {
        return $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $this->getDecoratedDataTable($view->getDataTable(), $variables),
            blockName: 'kreyu_data_table_column_label',
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderColumnHeader(Environment $environment, ColumnHeaderView $view, array $variables = []): string
    {
        return $this->renderColumnBlock($environment, $view, $variables, 'header');
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderColumnValue(Environment $environment, ColumnValueView $view, array $variables = []): string
    {
        return $this->renderColumnBlock($environment, $view, $variables, 'value');
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderAction(Environment $environment, ActionView $view, array $variables = []): string
    {
        return $this->renderThemeBlock(
            environment: $environment,
            context: $this->getDecoratedViewContext($environment, $view, $variables, 'action', 'control'),
            dataTable: $this->getDecoratedDataTable($view->getDataTable(), $variables),
            blockName: 'kreyu_data_table_action',
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderPagination(
        Environment $environment,
        DataTableView|PaginationView $view,
        array $variables = [],
    ): string {
        if ($view instanceof DataTableView) {
            /** @var PaginationView|null $paginationView */
            $paginationView = $view->vars['pagination'];

            $view = $paginationView ?? throw new RuntimeError('The data table has no pagination to render.');
        }

        return $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $this->getDecoratedDataTable($view->parent, $variables),
            blockName: 'kreyu_data_table_pagination',
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderFiltersForm(
        Environment $environment,
        FormInterface|FormView $form,
        array $variables = [],
    ): string {
        if ($form instanceof FormInterface) {
            $form = $form->createView();
        }

        return $this->renderThemeBlock(
            environment: $environment,
            context: ['form' => $form],
            dataTable: $this->getDecoratedFormDataTable($form, $variables),
            blockName: 'kreyu_data_table_filters_form',
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderPersonalizationForm(
        Environment $environment,
        FormInterface|FormView $form,
        array $variables = [],
    ): string {
        if ($form instanceof FormInterface) {
            $form = $form->createView();
        }

        return $this->renderThemeBlock(
            environment: $environment,
            context: ['form' => $form],
            dataTable: $this->getDecoratedFormDataTable($form, $variables),
            blockName: 'kreyu_data_table_personalization_form',
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderExportForm(
        Environment $environment,
        FormInterface|FormView $form,
        array $variables = [],
    ): string {
        if ($form instanceof FormInterface) {
            $form = $form->createView();
        }

        return $this->renderThemeBlock(
            environment: $environment,
            context: ['form' => $form],
            dataTable: $this->getDecoratedFormDataTable($form, $variables),
            blockName: 'kreyu_data_table_export_form',
        );
    }

    /**
     * Renders the first occurrence of a block in the themes of a given data table.
     *
     * For example, let's assume the data table has two themes:
     *
     * - `themes/theme-a.html.twig`
     * - `themes/theme-b.html.twig`
     *
     * Please note that the theme B is added after the theme A. Their content is as follows:
     *
     * ```
     * +----------------------------------------+----------------------------------------+
     * | themes/theme-a.html.twig               | themes/theme-b.html.twig               |
     * +----------------------------------------+----------------------------------------+
     * | {% block column_header %}              |                                        |
     * |     {{ block('column_label') }}        |                                        |
     * | {% endblock %}                         |                                        |
     * |                                        |                                        |
     * | {% block column_label %}               |  {% block column_label %}              |
     * |     Label A                            |      Label B                           |
     * | {% endblock %}                         |  {% endblock %}                        |
     * +----------------------------------------+----------------------------------------+
     * ```
     *
     * In this case, the `column_header` will render "Label A", because it has no idea about theme B.
     *
     * ```
     * +--------------------------------------------------------------+----------------------------------------+
     * | themes/theme-a.html.twig                                     | themes/theme-b.html.twig               |
     * +--------------------------------------------------------------+----------------------------------------+
     * | {% block column_header %}                                    |                                        |
     * |     {{ data_table_theme_block(data_table, 'column_label') }} |                                        |
     * | {% endblock %}                                               |                                        |
     * |                                                              |                                        |
     * | {% block column_label %}                                     | {% block column_label %}               |
     * |     Label A                                                  |     Label B                            |
     * | {% endblock %}                                               | {% endblock %}                         |
     * +--------------------------------------------------------------+----------------------------------------+
     * ```
     *
     * The order of the themes is important. Each theme overrides all the previous themes.
     * In this case, the `column_header` will render "Label B". The `data_table_theme_block` function
     * iterates through data table themes **in reverse** and renders the first block that matches the name.
     *
     * @throws RuntimeError if the block is not found in any of the given data table themes
     */
    public function renderThemeBlock(
        Environment $environment,
        array $context,
        DataTableView $dataTable,
        string $blockName,
        bool $resetAttr = false,
    ): string {
        /** @var list<string> $themes */
        $themes = $dataTable->vars['themes'];
        $hasAttributes = array_key_exists('attr', $context);

        if ($resetAttr && $hasAttributes) {
            $context['attr'] = [];
        }

        foreach (array_reverse($themes) as $theme) {
            $wrapper = $environment->load($theme);
            $hasBlock = $wrapper->hasBlock($blockName, $context);

            if ($hasBlock) {
                $context['theme'] = $theme;

                return $wrapper->renderBlock($blockName, $context);
            }
        }

        throw new RuntimeError(sprintf(
            'Block "%s" does not exist on any of the configured data table themes: %s',
            $blockName,
            implode(', ', array_map(static fn (string $theme) => "\"{$theme}\"", $themes)),
        ));
    }

    /**
     * @param FilterView|array<FilterView> $filterViews
     */
    public function generateFilterClearUrl(DataTableView $dataTableView, FilterView|array $filterViews): string
    {
        if ($filterViews instanceof FilterView) {
            $filterViews = [$filterViews];
        }

        return $this->filterClearUrlGenerator->generate($dataTableView, ...$filterViews);
    }

    /**
     * @param ColumnHeaderView|array<ColumnHeaderView> $columnHeaderViews
     */
    public function generateColumnSortUrl(
        DataTableView $dataTableView,
        ColumnHeaderView|array $columnHeaderViews,
    ): string {
        if ($columnHeaderViews instanceof ColumnHeaderView) {
            $columnHeaderViews = [$columnHeaderViews];
        }

        return $this->columnSortUrlGenerator->generate($dataTableView, ...$columnHeaderViews);
    }

    public function generatePaginationUrl(DataTableView $dataTableView, int $page): string
    {
        return $this->paginationUrlGenerator->generate($dataTableView, $page);
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    private function renderColumnBlock(
        Environment $environment,
        ColumnHeaderView|ColumnValueView $view,
        array $variables,
        string $blockName,
    ): string {
        $this->getDecoratedDataTable($view->getDataTable(), $variables);

        $template = $this->columnTemplateResolver->resolve($environment, $view);

        return $environment->load($template)->renderBlock($blockName, array_merge($view->vars, $variables));
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     *
     * @throws TwigException|\Throwable
     */
    private function getDecoratedViewContext(
        Environment $environment,
        ActionView $view,
        array $variables,
        string $prefix,
        string $suffix,
    ): array {
        $dataTable = $view->getDataTable();

        /** @var list<string> $blockPrefixes */
        $blockPrefixes = $view->vars['block_prefixes'];

        /** @var list<string> $themes */
        $themes = $dataTable->vars['themes'];

        /** @var array<string, mixed> $context */
        $context = array_merge($view->vars, $variables);
        $context['block_name'] = $prefix.'_'.$suffix;

        foreach ($blockPrefixes as $blockPrefix) {
            $blockName = $blockPrefix.'_'.$suffix;

            if ($prefix !== $blockPrefix) {
                $blockName = $prefix.'_'.$blockName;
            }

            foreach ($themes as $theme) {
                $wrapper = $environment->load($theme);
                $hasBlock = $wrapper->hasBlock($blockName, $context);

                if ($hasBlock) {
                    $context['block_name'] = $blockName;
                    $context['block_theme'] = $theme;

                    break 2;
                }
            }
        }

        return $context;
    }

    /**
     * @param array<string, mixed> $variables
     */
    private function getDecoratedDataTable(DataTableView $view, array $variables = []): DataTableView
    {
        $hasNoThemes = in_array($variables['themes'] ?? null, [null, false, '', '0', 0, []], strict: true);

        if ($hasNoThemes) {
            return $view;
        }

        $hasThemeList = is_array($variables['themes']);

        if (!$hasThemeList) {
            throw new RuntimeError('The "themes" option passed in the template must be an array.');
        }

        $view->vars['themes'] = $variables['themes'];

        return $view;
    }

    /**
     * @param array<string, mixed> $variables
     */
    private function getDecoratedFormDataTable(FormView $form, array $variables): DataTableView
    {
        /** @var DataTableView $dataTableView */
        $dataTableView = $form->vars['data_table_view'];

        return $this->getDecoratedDataTable($dataTableView, $variables);
    }
}
