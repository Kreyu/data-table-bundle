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
use Symfony\Contracts\Service\ResetInterface;
use Twig\BlockChain;
use Twig\Environment;
use Twig\Error\Error as TwigException;
use Twig\Error\RuntimeError;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/twig
 */
class DataTableRenderer implements DataTableRendererInterface, ResetInterface
{
    /**
     * @var array<string, BlockChain>
     */
    private array $blockChains = [];

    /**
     * @var array<string, array<string, string>>
     */
    private array $blockThemes = [];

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
            $view->vars['themes'] = BaseTheme::prependTo($themes);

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
        return $this->renderWithThemes($view, $variables, fn (): string => $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $view,
            blockName: 'data_table',
        ));
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderDataTableTable(Environment $environment, DataTableView $view, array $variables = []): string
    {
        return $this->renderWithThemes($view, $variables, fn (): string => $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $view,
            blockName: 'table',
        ));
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
        return $this->renderWithThemes($view, $variables, fn (): string => $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $view,
            blockName: 'action_bar',
        ));
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderHeaderRow(Environment $environment, HeaderRowView $view, array $variables = []): string
    {
        return $this->renderWithThemes($view->parent, $variables, fn (): string => $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $view->parent,
            blockName: 'header_row',
        ));
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderValueRow(Environment $environment, ValueRowView $view, array $variables = []): string
    {
        return $this->renderWithThemes($view->parent, $variables, fn (): string => $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $view->parent,
            blockName: 'value_row',
        ));
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderColumnLabel(Environment $environment, ColumnHeaderView $view, array $variables = []): string
    {
        return $this->renderWithThemes($view->getDataTable(), $variables, fn (): string => $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $view->getDataTable(),
            blockName: 'column_header_label',
        ));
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
        $isHidden = $view->vars['visible'] === false;

        if ($isHidden) {
            return '';
        }

        return $this->renderWithThemes($view->getDataTable(), $variables, fn (): string => $this->renderThemeBlock(
            environment: $environment,
            context: $this->getDecoratedViewContext($environment, $view, $variables, 'action', 'control'),
            dataTable: $view->getDataTable(),
            blockName: 'kreyu_data_table_action',
        ));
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

        return $this->renderWithThemes($view->parent, $variables, fn (): string => $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($view->vars, $variables),
            dataTable: $view->parent,
            blockName: 'pagination',
        ));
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

        return $this->renderFormBlock($environment, $form, $variables, 'filters_form');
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

        return $this->renderFormBlock($environment, $form, $variables, 'personalization_form');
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

        return $this->renderFormBlock($environment, $form, $variables, 'export_form');
    }

    /**
     * @throws RuntimeError if no data table theme defines the block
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
        $blockTheme = $this->getBlockThemes($environment, $themes)[$blockName] ?? null;

        if ($blockTheme === null) {
            throw new RuntimeError(sprintf(
                'Block "%s" does not exist in any configured data table theme: %s.',
                $blockName,
                implode(', ', array_map(static fn (string $theme) => "\"{$theme}\"", $themes)),
            ));
        }

        /** @var array<string, mixed> $blockContext */
        $blockContext = $context;
        $hasAttributes = array_key_exists('attr', $blockContext);

        if ($resetAttr && $hasAttributes) {
            $blockContext['attr'] = [];
        }

        $blockContext['theme'] = $blockTheme;

        return $this->getBlockChain($environment, $themes)->renderBlock($blockName, $blockContext);
    }

    public function reset(): void
    {
        $this->blockChains = [];
        $this->blockThemes = [];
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
        return $this->renderWithThemes($view->getDataTable(), $variables, function () use (
            $environment,
            $view,
            $variables,
            $blockName,
        ): string {
            $template = $this->columnTemplateResolver->resolve($environment, $view);

            $context = array_merge($view->vars, $variables, ['column_template' => $template]);

            return $environment->load($template)->renderBlock($blockName, $context);
        });
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    private function renderFormBlock(
        Environment $environment,
        FormView $form,
        array $variables,
        string $blockName,
    ): string {
        /** @var DataTableView $dataTable */
        $dataTable = $form->vars['data_table_view'];

        return $this->renderWithThemes($dataTable, $variables, fn (): string => $this->renderThemeBlock(
            environment: $environment,
            context: array_merge($variables, ['form' => $form]),
            dataTable: $dataTable,
            blockName: $blockName,
        ));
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
        /** @var list<string> $blockPrefixes */
        $blockPrefixes = $view->vars['block_prefixes'];

        /** @var list<string> $themes */
        $themes = $view->getDataTable()->vars['themes'];
        $blockThemes = $this->getBlockThemes($environment, $themes);

        /** @var array<string, mixed> $context */
        $context = array_merge($view->vars, $variables);
        $context['block_name'] = $prefix.'_'.$suffix;

        foreach ($blockPrefixes as $blockPrefix) {
            $blockName = $blockPrefix.'_'.$suffix;

            if ($prefix !== $blockPrefix) {
                $blockName = $prefix.'_'.$blockName;
            }

            $hasBlock = array_key_exists($blockName, $blockThemes);

            if ($hasBlock) {
                $context['block_name'] = $blockName;

                break;
            }
        }

        return $context;
    }

    /**
     * @param list<string> $themes
     */
    private function getBlockChain(Environment $environment, array $themes): BlockChain
    {
        $cacheKey = $this->getThemeListCacheKey($environment, $themes);

        return $this->blockChains[$cacheKey] ??= new BlockChain($environment, array_reverse($themes));
    }

    /**
     * @param list<string> $themes
     *
     * @return array<string, string> block name → last theme that defines it, directly or through "extends"
     */
    private function getBlockThemes(Environment $environment, array $themes): array
    {
        $cacheKey = $this->getThemeListCacheKey($environment, $themes);
        $isCached = array_key_exists($cacheKey, $this->blockThemes);

        if ($isCached) {
            return $this->blockThemes[$cacheKey];
        }

        $blockThemes = [];

        foreach (array_reverse($themes) as $theme) {
            $blockNames = $environment->load($theme)->getBlockNames();

            foreach ($blockNames as $blockName) {
                $blockThemes[$blockName] ??= $theme;
            }
        }

        return $this->blockThemes[$cacheKey] = $blockThemes;
    }

    /**
     * @param list<string> $themes
     */
    private function getThemeListCacheKey(Environment $environment, array $themes): string
    {
        return implode("\n", [spl_object_id($environment), ...$themes]);
    }

    /**
     * @param array<string, mixed> $variables
     * @param \Closure(): string $render
     *
     * @throws TwigException|\Throwable
     */
    private function renderWithThemes(DataTableView $view, array $variables, \Closure $render): string
    {
        $hasNoThemes = in_array($variables['themes'] ?? null, [null, false, '', '0', 0, []], strict: true);

        if ($hasNoThemes) {
            return $render();
        }

        $hasThemeList = is_array($variables['themes']);

        if (!$hasThemeList) {
            throw new RuntimeError('Option "themes" passed in the template must be an array.');
        }

        /** @var array<string> $themes */
        $themes = $variables['themes'];

        /** @var list<string> $tableThemes */
        $tableThemes = $view->vars['themes'];
        $view->vars['themes'] = BaseTheme::prependTo($themes);

        try {
            return $render();
        } finally {
            $view->vars['themes'] = $tableThemes;
        }
    }
}
