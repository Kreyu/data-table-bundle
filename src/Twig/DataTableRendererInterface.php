<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use Kreyu\Bundle\DataTableBundle\HeaderRowView;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationView;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Twig\Environment;
use Twig\Error\Error as TwigException;
use Twig\Error\RuntimeError;

interface DataTableRendererInterface
{
    /**
     * @param list<string> $themes
     */
    public function setDataTableThemes(DataTableView $view, array $themes, bool $only = false): void;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderDataTable(Environment $environment, DataTableView $view, array $variables = []): string;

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
    ): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderDataTableTable(Environment $environment, DataTableView $view, array $variables = []): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderDataTableActionBar(
        Environment $environment,
        DataTableView $view,
        array $variables = [],
    ): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderHeaderRow(Environment $environment, HeaderRowView $view, array $variables = []): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderValueRow(Environment $environment, ValueRowView $view, array $variables = []): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderColumnLabel(Environment $environment, ColumnHeaderView $view, array $variables = []): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderColumnHeader(Environment $environment, ColumnHeaderView $view, array $variables = []): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderColumnValue(Environment $environment, ColumnValueView $view, array $variables = []): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderAction(Environment $environment, ActionView $view, array $variables = []): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderPagination(
        Environment $environment,
        DataTableView|PaginationView $view,
        array $variables = [],
    ): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderFiltersForm(
        Environment $environment,
        FormInterface|FormView $form,
        array $variables = [],
    ): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderPersonalizationForm(
        Environment $environment,
        FormInterface|FormView $form,
        array $variables = [],
    ): string;

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TwigException|\Throwable
     */
    public function renderExportForm(
        Environment $environment,
        FormInterface|FormView $form,
        array $variables = [],
    ): string;

    /**
     * @throws RuntimeError
     */
    public function renderThemeBlock(
        Environment $environment,
        array $context,
        DataTableView $dataTable,
        string $blockName,
        bool $resetAttr = false,
    ): string;

    /**
     * @param FilterView|array<FilterView> $filterViews
     */
    public function generateFilterClearUrl(DataTableView $dataTableView, FilterView|array $filterViews): string;

    /**
     * @param ColumnHeaderView|array<ColumnHeaderView> $columnHeaderViews
     */
    public function generateColumnSortUrl(
        DataTableView $dataTableView,
        ColumnHeaderView|array $columnHeaderViews,
    ): string;

    public function generatePaginationUrl(DataTableView $dataTableView, int $page): string;
}
