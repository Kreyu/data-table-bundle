<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Environment;
use Twig\Error\Error as TwigError;
use Twig\Template;
use Twig\TemplateWrapper;

class ColumnTemplateResolver implements ColumnTemplateResolverInterface, ResetInterface
{
    public const TEMPLATE_PATHS_CONFIG = 'kreyu_data_table.column_template_paths';

    private const COLUMN_BLOCK_PATTERN = '/^column_(?<prefix>.+)_(?<block>value|header)$/';
    private const BUNDLE_COLUMN_TEMPLATE_PREFIX = '@KreyuDataTable/column/';
    private const TEMPLATE_NAMESPACE_PREFIX = '@';

    private const REMOVED_BLOCK_INSTRUCTIONS = [
        'kreyu_data_table_column_value' =>
            'Move its markup to block "value" of the column templates, in a directory listed for the theme in "'
                .self::TEMPLATE_PATHS_CONFIG
                .'".',
        'kreyu_data_table_column_header' => 'Move its markup to the theme\'s "column_header" block.',
        'column_template_paths' =>
            'Move its directories to "'.self::TEMPLATE_PATHS_CONFIG.'", under the theme template name.',
    ];

    /**
     * @var array<string, string>
     */
    private array $resolvedTemplates = [];

    /**
     * @var array<string, list<string>>
     */
    private array $themeTemplatePaths = [];

    /**
     * @param array<string, list<string>> $columnTemplatePaths
     */
    public function __construct(
        private readonly array $columnTemplatePaths = [],
    ) {}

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

        $paths = [];

        foreach ($this->getExtendsChain($environment, $wrapper) as $chainTemplate) {
            $configuredPaths = $this->columnTemplatePaths[$chainTemplate] ?? [];
            $paths = [...$paths, ...array_reverse($configuredPaths)];
        }

        return $this->themeTemplatePaths[$cacheKey] = $paths;
    }

    /**
     * @return list<string>
     */
    private function getExtendsChain(Environment $environment, TemplateWrapper $wrapper): array
    {
        $extendsChain = [];
        $template = $wrapper->unwrap($environment);

        while ($template !== false) {
            $templateName = $template->getTemplateName();
            $isCircularChain = in_array($templateName, $extendsChain, strict: true);

            if ($isCircularChain) {
                break;
            }

            $extendsChain[] = $templateName;
            $template = $this->findParentTemplate($template);
        }

        return $extendsChain;
    }

    private function findParentTemplate(Template $template): Template|false
    {
        try {
            return $template->getParent([]);
        } catch (TwigError) {
            return false;
        }
    }

    private function assertNoColumnBlocks(TemplateWrapper $wrapper, string $theme): void
    {
        foreach ($wrapper->getBlockNames() as $blockName) {
            $removedBlockInstruction = self::REMOVED_BLOCK_INSTRUCTIONS[$blockName] ?? null;

            if ($removedBlockInstruction !== null) {
                throw new \LogicException(sprintf(
                    'Data table theme "%s" defines block "%s", which data tables no longer render. %s',
                    $theme,
                    $blockName,
                    $removedBlockInstruction,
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
                'Data table theme "%s" defines block "%s", which columns no longer render. Move it to block "%s" of a "%s" column template, in a directory listed for the theme in "%s".',
                $theme,
                $blockName,
                $matches['block'] ?? 'value',
                ($matches['prefix'] ?? 'column').'.html.twig',
                self::TEMPLATE_PATHS_CONFIG,
            ));
        }
    }
}
