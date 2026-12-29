<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Kreyu\Bundle\DataTableBundle\Action\BatchSelectionUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolverInterface;
use Twig\Environment;
use Twig\Error\Error as TwigError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/twig
 */
final class DataTableExtension extends AbstractExtension
{
    private const COMPILER_CLASSES = [ColumnParentNodeVisitor::class, ColumnParentExpression::class];
    private const CONFIRMATION_TRIGGER_ATTRIBUTES = ['class', 'id', 'style', 'title', 'type', 'data-testid'];

    public function __construct(
        private readonly DataTableRendererInterface $renderer,
        private readonly UrlQueryParametersResolverInterface $urlQueryParametersResolver,
        private readonly ColumnTemplateResolverInterface $columnTemplateResolver,
        private readonly BatchSelectionUrlGeneratorInterface $batchSelectionUrlGenerator,
    ) {}

    public function getRenderer(): DataTableRendererInterface
    {
        return $this->renderer;
    }

    /**
     * @param array<string, mixed> $context
     *
     * @throws TwigError if a theme fails to load
     */
    public function resolveColumnParent(
        Environment $environment,
        array $context,
        string $template,
        string $caller,
    ): string {
        /** @var DataTableView|mixed $dataTable */
        $dataTable = $context['data_table'] ?? null;

        if (!$dataTable instanceof DataTableView) {
            return $template;
        }

        /** @var list<string> $themes */
        $themes = $dataTable->vars['themes'];

        return $this->columnTemplateResolver->resolveParent($environment, $template, $caller, $themes);
    }

    public function getNodeVisitors(): array
    {
        return [
            new ColumnParentNodeVisitor(),
        ];
    }

    public function getLastModified(): int
    {
        $lastModified = parent::getLastModified();

        foreach (self::COMPILER_CLASSES as $compilerClass) {
            $fileName = (new \ReflectionClass($compilerClass))->getFileName();

            if ($fileName === false) {
                continue;
            }

            $lastModified = max($lastModified, (int) filemtime($fileName));
        }

        return $lastModified;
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
            new TwigFunction('data_table_batch_select_all_url', $this->batchSelectionUrlGenerator->generate(...)),
            new TwigFunction('data_table_batch_selection_key', $this->batchSelectionUrlGenerator->generateKey(...)),
            new TwigFunction('data_table_confirm_button_attributes', self::getConfirmButtonAttributes(...)),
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

        return $functions;
    }

    public function getTokenParsers(): array
    {
        return [
            new DataTableThemeTokenParser(),
        ];
    }

    /**
     * @param array<string, mixed> $attributes the attributes of a confirmable action
     *
     * @return array<string, mixed>
     */
    private static function getConfirmButtonAttributes(array $attributes): array
    {
        return array_filter(
            $attributes,
            static fn (string $name): bool => (
                !in_array($name, self::CONFIRMATION_TRIGGER_ATTRIBUTES, strict: true)
                && !str_starts_with($name, 'aria-')
            ),
            \ARRAY_FILTER_USE_KEY,
        );
    }
}
