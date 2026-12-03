<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Environment;
use Twig\TemplateWrapper;

class ColumnTemplateResolver implements ColumnTemplateResolverInterface, ResetInterface
{
    private const TEMPLATE_PATHS_BLOCK = 'column_template_paths';
    private const COLUMN_BLOCK_PATTERN = '/^column_(?<prefix>.+)_(?<block>value|header)$/';
    private const BUNDLE_COLUMN_TEMPLATE_PREFIX = '@KreyuDataTable/column/';
    private const TEMPLATE_NAMESPACE_PREFIX = '@';

    private const REMOVED_COLUMN_BLOCK_TARGETS = [
        'kreyu_data_table_column_value' => 'the "value" block of the column templates in a directory listed in the "column_template_paths" block of the theme',
        'kreyu_data_table_column_header' => 'the "column_header" block of the theme',
    ];

    /**
     * @var array<string, string>
     */
    private array $resolvedTemplates = [];

    /**
     * @var array<string, list<string>>
     */
    private array $themeTemplatePaths = [];

    public function resolve(Environment $environment, ColumnHeaderView|ColumnValueView $view): string
    {
        /** @var string $template */
        $template = $view->vars['template'];

        /** @var list<string> $themes */
        $themes = $view->getDataTable()->vars['themes'];

        $cacheKey = implode("\n", [spl_object_id($environment), $template, ...$themes]);

        return $this->resolvedTemplates[$cacheKey] ??= $this->findTemplate($environment, $template, $themes);
    }

    public function getTemplatePaths(Environment $environment, array $themes): array
    {
        $paths = [];

        foreach (array_reverse($themes) as $theme) {
            $paths = [...$paths, ...$this->getThemeTemplatePaths($environment, $theme)];
        }

        return array_values(array_unique($paths));
    }

    public function reset(): void
    {
        $this->resolvedTemplates = [];
        $this->themeTemplatePaths = [];
    }

    public static function getThemedTemplate(string $path, string $template): string
    {
        $isBundleTemplate = str_starts_with($template, self::BUNDLE_COLUMN_TEMPLATE_PREFIX);

        if ($isBundleTemplate) {
            return $path.'/'.substr($template, strlen(self::BUNDLE_COLUMN_TEMPLATE_PREFIX));
        }

        $isNamespacedTemplate = str_starts_with($template, self::TEMPLATE_NAMESPACE_PREFIX);

        if ($isNamespacedTemplate) {
            return $path.'/'.substr($template, strlen(self::TEMPLATE_NAMESPACE_PREFIX));
        }

        return $path.'/'.$template;
    }

    /**
     * @param list<string> $themes
     */
    private function findTemplate(Environment $environment, string $template, array $themes): string
    {
        $loader = $environment->getLoader();

        foreach ($this->getTemplatePaths($environment, $themes) as $path) {
            $themedTemplate = self::getThemedTemplate($path, $template);
            $hasThemedTemplate = $loader->exists($themedTemplate);

            if ($hasThemedTemplate) {
                return $themedTemplate;
            }
        }

        return $template;
    }

    /**
     * @return list<string>
     */
    private function getThemeTemplatePaths(Environment $environment, string $theme): array
    {
        $cacheKey = spl_object_id($environment)."\n".$theme;
        $isCached = array_key_exists($cacheKey, $this->themeTemplatePaths);

        if ($isCached) {
            return $this->themeTemplatePaths[$cacheKey];
        }

        $wrapper = $environment->load($theme);

        $this->assertNoColumnBlocks($wrapper, $theme);

        $hasTemplatePaths = $wrapper->hasBlock(self::TEMPLATE_PATHS_BLOCK);

        if (!$hasTemplatePaths) {
            return $this->themeTemplatePaths[$cacheKey] = [];
        }

        $renderedPaths = $wrapper->renderBlock(self::TEMPLATE_PATHS_BLOCK);
        $lines = explode("\n", $renderedPaths);
        $paths = array_filter(array_map(trim(...), $lines), static fn (string $path): bool => $path !== '');

        return $this->themeTemplatePaths[$cacheKey] = array_reverse(array_values($paths));
    }

    private function assertNoColumnBlocks(TemplateWrapper $wrapper, string $theme): void
    {
        foreach ($wrapper->getBlockNames() as $blockName) {
            $removedBlockTarget = self::REMOVED_COLUMN_BLOCK_TARGETS[$blockName] ?? null;

            if ($removedBlockTarget !== null) {
                throw new \LogicException(sprintf(
                    'The data table theme "%s" defines the "%s" block, which data tables no longer render. Move its markup to %s.',
                    $theme,
                    $blockName,
                    $removedBlockTarget,
                ));
            }

            $matches = [];
            $isColumnValueBlock = $blockName === 'column_value';
            $isColumnTypeBlock = preg_match(self::COLUMN_BLOCK_PATTERN, $blockName, $matches) === 1;
            $isColumnBlock = $isColumnValueBlock || $isColumnTypeBlock;

            if (!$isColumnBlock) {
                continue;
            }

            throw new \LogicException(sprintf(
                'The data table theme "%s" defines the "%s" block, which columns no longer render. Move it to the "%s" block of a "%s" column template in a directory listed in the "%s" block of the theme.',
                $theme,
                $blockName,
                $matches['block'] ?? 'value',
                ($matches['prefix'] ?? 'column').'.html.twig',
                self::TEMPLATE_PATHS_BLOCK,
            ));
        }
    }
}
