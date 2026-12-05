<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Environment;
use Twig\Error\LoaderError;

class ColumnTemplateResolver implements ColumnTemplateResolverInterface, ResetInterface
{
    public const TEMPLATE_PATHS_CONFIG = 'kreyu_data_table.column_template_paths';

    private const BUNDLE_COLUMN_TEMPLATE_PREFIX = '@KreyuDataTable/column/';
    private const BUNDLE_TEMPLATE_PREFIX = '@KreyuDataTable/';
    private const TEMPLATE_NAMESPACE_PREFIX = '@';
    private const TEMPLATE_DIRECTORY_SEPARATOR = '/';
    private const TWIG_EXTENSION = '.twig';
    private const SHORT_NAME_SUFFIX = '.html.twig';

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
        private readonly TemplateExtendsChain $templateExtendsChain,
        private readonly array $columnTemplatePaths = [],
    ) {}

    public function resolve(Environment $environment, ColumnHeaderView|ColumnValueView $view): string
    {
        /** @var string $template */
        $template = $view->vars['template'];

        /** @var list<string> $themes */
        $themes = $view->getDataTable()->vars['themes'];

        $cacheKey = implode("\n", [spl_object_id($environment), $template, ...$themes]);

        return $this->resolvedTemplates[$cacheKey] ??= $this->findTemplate($environment, $view, $template, $themes);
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

    public static function expandShortName(string $template): string
    {
        $isShortName = self::isShortName($template);

        if ($isShortName) {
            return self::BUNDLE_COLUMN_TEMPLATE_PREFIX.$template.self::SHORT_NAME_SUFFIX;
        }

        return $template;
    }

    private static function isShortName(string $template): bool
    {
        $hasDirectory = str_contains($template, self::TEMPLATE_DIRECTORY_SEPARATOR);
        $hasExtension = str_contains($template, self::TWIG_EXTENSION);

        return !$hasDirectory && !$hasExtension;
    }

    /**
     * @param list<string> $themes
     *
     * @throws LoaderError
     */
    private function findTemplate(
        Environment $environment,
        ColumnHeaderView|ColumnValueView $view,
        string $template,
        array $themes,
    ): string {
        $loader = $environment->getLoader();
        $expandedTemplate = self::expandShortName($template);
        $templatePaths = $this->getTemplatePaths($environment, $themes);

        $candidates = [
            ...array_map(
                static fn (string $path): string => self::getThemedTemplate($path, $expandedTemplate),
                $templatePaths,
            ),
            $expandedTemplate,
        ];

        foreach ($candidates as $candidate) {
            $hasCandidate = $loader->exists($candidate);

            if ($hasCandidate) {
                return $candidate;
            }
        }

        throw $this->createTemplateNotFoundError($view, $template, $templatePaths, $candidates);
    }

    /**
     * @param list<string> $templatePaths
     * @param list<string> $candidates
     */
    private function createTemplateNotFoundError(
        ColumnHeaderView|ColumnValueView $view,
        string $template,
        array $templatePaths,
        array $candidates,
    ): LoaderError {
        /** @var string $columnName */
        $columnName = $view->vars['name'];

        $triedTemplates = implode('", "', $candidates);
        $isShortName = self::isShortName($template);

        if (!$isShortName) {
            return new LoaderError(sprintf(
                'Template "%s" of column "%s" was not found. Tried "%s". Create one of them, or fix the path.',
                $template,
                $columnName,
                $triedTemplates,
            ));
        }

        $appPath = $this->findAppTemplatePath($templatePaths);

        if ($appPath === null) {
            return new LoaderError(sprintf(
                'Template "%s" of column "%s" was not found. Tried "%s". Add your template directory to "%s", or pass the template\'s full path.',
                $template,
                $columnName,
                $triedTemplates,
                self::TEMPLATE_PATHS_CONFIG,
            ));
        }

        return new LoaderError(sprintf(
            'Template "%s" of column "%s" was not found. Tried "%s". Create one of them, or pass the template\'s full path, e.g. "%s/%s%s".',
            $template,
            $columnName,
            $triedTemplates,
            $appPath,
            $template,
            self::SHORT_NAME_SUFFIX,
        ));
    }

    /**
     * @param list<string> $templatePaths
     */
    private function findAppTemplatePath(array $templatePaths): ?string
    {
        foreach ($templatePaths as $path) {
            $isBundlePath = str_starts_with($path, self::BUNDLE_TEMPLATE_PREFIX);

            if (!$isBundlePath) {
                return $path;
            }
        }

        return null;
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

        $paths = [];

        foreach ($this->templateExtendsChain->get($environment, $theme) as $chainTemplate) {
            $configuredPaths = $this->columnTemplatePaths[$chainTemplate] ?? [];
            $paths = [...$paths, ...array_reverse($configuredPaths)];
        }

        return $this->themeTemplatePaths[$cacheKey] = $paths;
    }
}
