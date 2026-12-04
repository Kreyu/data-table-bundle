<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolverInterface;
use Twig\DeprecatedCallableInfo;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class DataTableExtension extends AbstractExtension
{
    public function __construct(
        private readonly DataTableRendererInterface $renderer,
        private readonly UrlQueryParametersResolverInterface $urlQueryParametersResolver,
    ) {}

    public function getRenderer(): DataTableRendererInterface
    {
        return $this->renderer;
    }

    public function getFunctions(): array
    {
        $renderer = $this->renderer;

        $definitions = [
            'data_table' => $renderer->renderDataTable(...),
            'data_table_table' => $renderer->renderDataTableTable(...),
            'data_table_action_bar' => $renderer->renderDataTableActionBar(...),
            'data_table_header_row' => $renderer->renderHeaderRow(...),
            'data_table_value_row' => $renderer->renderValueRow(...),
            'data_table_column_label' => $renderer->renderColumnLabel(...),
            'data_table_column_header' => $renderer->renderColumnHeader(...),
            'data_table_column_value' => $renderer->renderColumnValue(...),
            'data_table_action' => $renderer->renderAction(...),
            'data_table_pagination' => $renderer->renderPagination(...),
            'data_table_filters_form' => $renderer->renderFiltersForm(...),
            'data_table_personalization_form' => $renderer->renderPersonalizationForm(...),
            'data_table_export_form' => $renderer->renderExportForm(...),
        ];

        $functions = [
            new TwigFunction('data_table_filter_clear_url', $renderer->generateFilterClearUrl(...)),
            new TwigFunction('data_table_column_sort_url', $renderer->generateColumnSortUrl(...)),
            new TwigFunction('data_table_pagination_url', $renderer->generatePaginationUrl(...)),
            new TwigFunction('data_table_url_query_parameters', $this->urlQueryParametersResolver->resolve(...)),
            new TwigFunction('data_table_theme_block', $renderer->renderThemeBlock(...), [
                'needs_environment' => true,
                'needs_context' => true,
                'is_safe' => ['html'],
            ]),
        ];

        foreach ($definitions as $name => $callable) {
            $functions[] = new TwigFunction($name, $callable, [
                'needs_environment' => true,
                'is_safe' => ['html'],
            ]);
        }

        $functions[] = new TwigFunction('data_table_form_aware', $renderer->renderDataTableFormAware(...), [
            'needs_environment' => true,
            'is_safe' => ['html'],
            'deprecation_info' => new DeprecatedCallableInfo('kreyu/data-table-bundle', '0.25'),
        ]);

        return $functions;
    }

    public function getTokenParsers(): array
    {
        return [
            new DataTableThemeTokenParser(),
        ];
    }
}
