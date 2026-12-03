<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\DataCollector\Proxy;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataCollector\DataTableDataCollectorInterface;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolver;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolverInterface;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Environment;
use Twig\Error\Error as TwigError;
use Twig\Node\Expression\ConstantExpression;

class ColumnTemplateResolverDataCollectorProxy implements ColumnTemplateResolverInterface, ResetInterface
{
    private const DIRECTORY_PLACEHOLDER = '<directory>';
    private const COLLECTION_ENTRY_SUFFIX = '[]';

    /**
     * @var array<string, true>
     */
    private array $checkedColumns = [];

    /**
     * @var array<string, list<string>>
     */
    private array $extendsChains = [];

    public function __construct(
        private readonly ColumnTemplateResolverInterface $resolver,
        private readonly DataTableDataCollectorInterface $dataCollector,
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

        try {
            $extendsChain = $this->getExtendsChain($environment, $template);
        } catch (TwigError $error) {
            $this->dataCollector->collectColumnTemplateWarning(
                $dataTableName,
                $columnName,
                sprintf(
                    'Column "%s" renders "%s", but its theme templates were not checked: %s',
                    $columnName,
                    $template,
                    $error->getMessage(),
                ),
                [],
            );

            return $template;
        }

        $themePaths = [];

        foreach ($themes as $theme) {
            $themePaths[$theme] = $this->resolver->getTemplatePaths($environment, [$theme]);
        }

        $handledPaths = $this->getHandledPaths($environment, $columnTemplate, $themePaths);

        foreach ($this->resolver->getTemplatePaths($environment, $themes) as $path) {
            $isHandledPath = in_array($path, $handledPaths, strict: true);

            if ($isHandledPath) {
                continue;
            }

            $this->checkTemplatePath(
                environment: $environment,
                column: ['data_table' => $dataTableName, 'name' => $columnName, 'template' => $columnTemplate],
                extendsChain: $extendsChain,
                path: $path,
                theme: $this->findPathTheme($themePaths, $path),
            );
        }

        return $template;
    }

    public function getTemplatePaths(Environment $environment, array $themes): array
    {
        return $this->resolver->getTemplatePaths($environment, $themes);
    }

    public function reset(): void
    {
        $this->checkedColumns = [];
        $this->extendsChains = [];

        if ($this->resolver instanceof ResetInterface) {
            $this->resolver->reset();
        }
    }

    /**
     * @param array{data_table: string, name: string, template: string} $column
     * @param list<string> $extendsChain
     */
    private function checkTemplatePath(
        Environment $environment,
        array $column,
        array $extendsChain,
        string $path,
        string $theme,
    ): void {
        $themedChain = array_map(
            static fn (string $chainTemplate): string => ColumnTemplateResolver::getThemedTemplate(
                $path,
                $chainTemplate,
            ),
            $extendsChain,
        );

        $themedChainTemplates = array_intersect($themedChain, $extendsChain);

        if ($themedChainTemplates !== []) {
            return;
        }

        $loader = $environment->getLoader();

        foreach (array_slice($extendsChain, offset: 1, preserve_keys: true) as $index => $chainTemplate) {
            $themeTemplate = $themedChain[$index];
            $hasThemeTemplate = $loader->exists($themeTemplate);

            if (!$hasThemeTemplate) {
                continue;
            }

            $this->dataCollector->collectColumnTemplateWarning(
                $column['data_table'],
                $column['name'],
                sprintf(
                    'Column "%s" renders "%s", which extends "%s", so the theme\'s "%s" is skipped.',
                    $column['name'],
                    $extendsChain[0],
                    $chainTemplate,
                    $themeTemplate,
                ),
                [
                    sprintf(
                        'In "%s", extend "%s" instead of "%s".',
                        $extendsChain[$index - 1],
                        $themeTemplate,
                        $chainTemplate,
                    ),
                    sprintf(
                        'Or create "%s" that extends "%s", in a directory listed for "%s" or for a theme that extends it in "%s".',
                        ColumnTemplateResolver::getThemedTemplate(self::DIRECTORY_PLACEHOLDER, $column['template']),
                        $column['template'],
                        $theme,
                        ColumnTemplateResolver::TEMPLATE_PATHS_CONFIG,
                    ),
                ],
            );

            return;
        }
    }

    /**
     * @param array<string, list<string>> $themePaths
     *
     * @return list<string>
     */
    private function getHandledPaths(Environment $environment, string $columnTemplate, array $themePaths): array
    {
        $loader = $environment->getLoader();
        $handledPaths = [];

        foreach ($themePaths as $paths) {
            foreach ($paths as $path) {
                $themedColumnTemplate = ColumnTemplateResolver::getThemedTemplate($path, $columnTemplate);
                $hasThemedColumnTemplate = $loader->exists($themedColumnTemplate);

                if ($hasThemedColumnTemplate) {
                    $handledPaths = [...$handledPaths, ...$paths];

                    break;
                }
            }
        }

        return $handledPaths;
    }

    /**
     * @param array<string, list<string>> $themePaths
     */
    private function findPathTheme(array $themePaths, string $path): string
    {
        foreach ($themePaths as $theme => $paths) {
            $isThemePath = in_array($path, $paths, strict: true);

            if ($isThemePath) {
                return $theme;
            }
        }

        return '';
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

    /**
     * @return list<string>
     *
     * @throws TwigError
     */
    private function getExtendsChain(Environment $environment, string $template): array
    {
        $cacheKey = spl_object_id($environment)."\n".$template;
        $isCached = array_key_exists($cacheKey, $this->extendsChains);

        if ($isCached) {
            return $this->extendsChains[$cacheKey];
        }

        $extendsChain = [];
        $chainTemplate = $template;

        while ($chainTemplate !== null) {
            $isCircularChain = in_array($chainTemplate, $extendsChain, strict: true);

            if ($isCircularChain) {
                break;
            }

            $extendsChain[] = $chainTemplate;
            $chainTemplate = $this->findParentTemplate($environment, $chainTemplate);
        }

        return $this->extendsChains[$cacheKey] = $extendsChain;
    }

    /**
     * @throws TwigError
     */
    private function findParentTemplate(Environment $environment, string $template): ?string
    {
        $source = $environment->getLoader()->getSourceContext($template);
        $module = $environment->parse($environment->tokenize($source));

        $hasParent = $module->hasNode('parent');

        if (!$hasParent) {
            return null;
        }

        $parent = $module->getNode('parent');

        if (!$parent instanceof ConstantExpression) {
            return null;
        }

        /** @var mixed $parentTemplate */
        $parentTemplate = $parent->getAttribute('value');

        return is_string($parentTemplate) ? $parentTemplate : null;
    }
}
