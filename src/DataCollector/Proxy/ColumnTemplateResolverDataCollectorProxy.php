<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\DataCollector\Proxy;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataCollector\DataTableDataCollectorInterface;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolver;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolverInterface;
use Kreyu\Bundle\DataTableBundle\Twig\TemplateExtendsChain;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Environment;
use Twig\Error\Error as TwigError;

class ColumnTemplateResolverDataCollectorProxy implements ColumnTemplateResolverInterface, ResetInterface
{
    private const COLLECTION_ENTRY_SUFFIX = '[]';
    private const BUNDLE_COLUMN_TEMPLATE_PATTERN = '~^@!?KreyuDataTable/(?:theme/[^/]+/)?column/(?<name>.+)$~';

    /**
     * @var array<string, true>
     */
    private array $checkedColumns = [];

    public function __construct(
        private readonly ColumnTemplateResolverInterface $resolver,
        private readonly DataTableDataCollectorInterface $dataCollector,
        private readonly TemplateExtendsChain $templateExtendsChain,
    ) {}

    public function resolve(Environment $environment, ColumnHeaderView|ColumnValueView $view): string
    {
        $template = $this->resolver->resolve($environment, $view);

        $dataTableView = $view->getDataTable();

        /** @var string $dataTableName */
        $dataTableName = $dataTableView->vars['name'];

        /** @var list<string> $themes */
        $themes = $dataTableView->vars['themes'];

        /** @var string $columnTemplate */
        $columnTemplate = $view->vars['template'];

        $columnPath = $this->getColumnPath($view);
        $columnKey = serialize([spl_object_id($environment), $dataTableName, $themes, $columnPath, $columnTemplate]);
        $isCheckedColumn = array_key_exists($columnKey, $this->checkedColumns);

        if ($isCheckedColumn) {
            return $template;
        }

        $this->checkedColumns[$columnKey] = true;

        $columnName = $this->formatColumnPath($columnPath);

        $this->dataCollector->collectColumnTemplate(
            $dataTableName,
            $columnName,
            $template,
            $this->resolver->getCandidates($environment, $columnTemplate, $themes),
        );

        /** @var array<string, mixed> $context */
        $context = $view->vars;

        try {
            $extendsChain = $this->templateExtendsChain->get($environment, $template, $context);
        } catch (TwigError) {
            return $template;
        }

        $this->checkExtendsChain($environment, $dataTableName, $columnName, $extendsChain, $themes);

        return $template;
    }

    public function getColumnTemplateName(string $template): string
    {
        return $this->resolver->getColumnTemplateName($template);
    }

    public function getCandidates(Environment $environment, string $template, array $themes): array
    {
        return $this->resolver->getCandidates($environment, $template, $themes);
    }

    public function resolveParent(Environment $environment, string $template, string $caller, array $themes): string
    {
        return $this->resolver->resolveParent($environment, $template, $caller, $themes);
    }

    public function reset(): void
    {
        $this->checkedColumns = [];

        if ($this->resolver instanceof ResetInterface) {
            $this->resolver->reset();
        }
    }

    /**
     * @param list<string> $extendsChain
     * @param list<string> $themes
     */
    private function checkExtendsChain(
        Environment $environment,
        string $dataTableName,
        string $columnName,
        array $extendsChain,
        array $themes,
    ): void {
        foreach (array_slice($extendsChain, offset: 1, preserve_keys: true) as $index => $chainTemplate) {
            $childTemplate = $extendsChain[$index - 1];
            $isBundleChild = $this->findBuiltInTemplate($childTemplate) !== null;
            $isOriginalRequested = str_starts_with($chainTemplate, '@!');

            if ($isBundleChild || $isOriginalRequested) {
                return;
            }

            $builtInTemplate = $this->findBuiltInTemplate($chainTemplate);

            if ($builtInTemplate === null) {
                continue;
            }

            $themeTemplate = $this->resolver->resolveParent($environment, $builtInTemplate, $childTemplate, $themes);
            $isThemeTemplateInChain = in_array($themeTemplate, $extendsChain, strict: true);

            if ($isThemeTemplateInChain) {
                return;
            }

            $this->dataCollector->collectColumnTemplateWarning(
                $dataTableName,
                $columnName,
                sprintf(
                    'Column "%s" renders "%s", which extends "%s", so "%s" is skipped.',
                    $columnName,
                    $extendsChain[0],
                    $chainTemplate,
                    $themeTemplate,
                ),
                [
                    sprintf(
                        'In "%s", extend "%s" instead. It renders the copy of the table\'s theme.',
                        $childTemplate,
                        $builtInTemplate,
                    ),
                ],
            );

            return;
        }
    }

    private function findBuiltInTemplate(string $template): ?string
    {
        $isBundleColumnTemplate = preg_match(self::BUNDLE_COLUMN_TEMPLATE_PATTERN, $template, $matches) === 1;

        if (!$isBundleColumnTemplate) {
            return null;
        }

        return ColumnTemplateResolver::BUNDLE_COLUMN_DIRECTORY.$matches['name'];
    }

    /**
     * @return list<string|null>
     */
    private function getColumnPath(ColumnHeaderView|ColumnValueView $view): array
    {
        /** @var string $columnName */
        $columnName = $view->vars['name'];

        if ($view instanceof ColumnHeaderView) {
            return [$columnName];
        }

        $originRow = $view->parent->origin;

        if ($originRow === null) {
            return [$columnName];
        }

        $parentView = $this->findParentColumnView($originRow, $view);

        if ($parentView === null) {
            return [null];
        }

        return [...$this->getColumnPath($parentView), null];
    }

    private function findParentColumnView(ValueRowView $row, ColumnValueView $view): ?ColumnValueView
    {
        foreach ($row->children as $columnView) {
            /** @var mixed $childViews */
            $childViews = $columnView->vars['children'] ?? [];
            $hasChildViews = is_array($childViews);

            if (!$hasChildViews) {
                continue;
            }

            $isParentView = in_array($view, $childViews, strict: true);

            if ($isParentView) {
                return $columnView;
            }
        }

        return null;
    }

    /**
     * @param list<string|null> $columnPath
     */
    private function formatColumnPath(array $columnPath): string
    {
        $columnName = '';

        foreach ($columnPath as $segment) {
            $columnName .= $segment ?? self::COLLECTION_ENTRY_SUFFIX;
        }

        return $columnName;
    }
}
