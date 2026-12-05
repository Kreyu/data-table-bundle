<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DependencyInjection\Configuration;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Environment;
use Twig\Error\LoaderError;

class ColumnTemplateResolver implements ColumnTemplateResolverInterface, ResetInterface
{
    public const BUNDLE_COLUMN_DIRECTORY = '@KreyuDataTable/column/';

    private const NATIVE_BUNDLE_COLUMN_DIRECTORY = '@!KreyuDataTable/column/';
    private const BUNDLE_NAMESPACE = 'KreyuDataTable';
    private const PARENT_DIRECTORY_SEGMENT = '..';
    private const APP_THEME_COLUMN_TEMPLATE = '%s/theme/%s/column/%s';
    private const BUNDLE_THEME_COLUMN_TEMPLATE = '@KreyuDataTable/theme/%s/column/%s';
    private const THEME_TEMPLATE_PATTERN = '~^(?:@!?(?<namespace>KreyuDataTable)|%s)/theme/(?<name>[^/]+)\.html\.twig$~';
    private const BLOCK_ONLY_THEME_PREFIX = '_';
    private const BUNDLE_ICON_THEME_PATTERN = '~^(?:[^/]+_)?icons_~';
    private const SUGGESTION_PATTERN = '~^(?:@!?(?<bundle>KreyuDataTable)/|@[^/]+/|(?:.*/)?%s/)?(?:theme/[^/]+/)?(?:column/)?(?<name>.+)$~';
    private const TWIG_EXTENSION = '.twig';
    private const DEFAULT_TEMPLATE_EXTENSION = '.html.twig';

    /**
     * @var array<string, string>
     */
    private array $resolvedTemplates = [];

    /**
     * @var array<string, string>
     */
    private array $resolvedParents = [];

    /**
     * @var array<string, list<string>>
     */
    private array $chainThemeNames = [];

    public function __construct(
        private readonly TemplateExtendsChain $templateExtendsChain,
        private readonly string $templateDirectory = Configuration::DEFAULT_TEMPLATE_DIRECTORY,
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

    public function getColumnTemplateName(string $template): string
    {
        $columnName = $this->findColumnName($template);

        if ($columnName !== null) {
            return $columnName;
        }

        throw new \InvalidArgumentException(sprintf(
            'Template "%s" is outside the column template directories "%s" and "%s". Move it to "%s".',
            $template,
            $this->getAppColumnDirectory(),
            self::BUNDLE_COLUMN_DIRECTORY,
            $this->getSuggestedColumnTemplate($template),
        ));
    }

    public function getCandidates(Environment $environment, string $template, array $themes): array
    {
        $columnName = $this->getColumnTemplateName($template);
        $isNativeBundleTemplate = str_starts_with($template, self::NATIVE_BUNDLE_COLUMN_DIRECTORY);

        if ($isNativeBundleTemplate) {
            return [$template];
        }

        $isBundleTemplate = str_starts_with($template, self::BUNDLE_COLUMN_DIRECTORY);
        $candidates = [];

        foreach ($this->getThemeNames($environment, $themes) as $themeName) {
            $candidates[] = sprintf(self::APP_THEME_COLUMN_TEMPLATE, $this->templateDirectory, $themeName, $columnName);

            if ($isBundleTemplate) {
                $candidates[] = sprintf(self::BUNDLE_THEME_COLUMN_TEMPLATE, $themeName, $columnName);
            }
        }

        $candidates[] = $template;

        return $candidates;
    }

    public function resolveParent(Environment $environment, string $template, string $caller, array $themes): string
    {
        $cacheKey = implode("\n", [spl_object_id($environment), $template, $caller, ...$themes]);

        return $this->resolvedParents[$cacheKey] ??= $this->findParent($environment, $template, $caller, $themes);
    }

    public function reset(): void
    {
        $this->resolvedTemplates = [];
        $this->resolvedParents = [];
        $this->chainThemeNames = [];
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
        $candidates = $this->getCandidates($environment, $template, $themes);
        $existingCandidate = $this->findExistingTemplate($environment, $candidates);

        if ($existingCandidate !== null) {
            return $existingCandidate;
        }

        /** @var string $columnName */
        $columnName = $view->vars['name'];

        throw new LoaderError(sprintf(
            'Template "%s" of column "%s" was not found. Looked in: "%s".',
            $template,
            $columnName,
            implode('", "', $candidates),
        ));
    }

    /**
     * @param list<string> $themes
     */
    private function findParent(Environment $environment, string $template, string $caller, array $themes): string
    {
        $candidates = $this->getCandidates($environment, $template, $themes);
        $callerIndex = array_search($caller, $candidates, strict: true);

        if ($callerIndex !== false) {
            $candidates = array_slice($candidates, $callerIndex + 1);
        }

        return $this->findExistingTemplate($environment, $candidates) ?? $template;
    }

    /**
     * @param list<string> $templates
     */
    private function findExistingTemplate(Environment $environment, array $templates): ?string
    {
        $loader = $environment->getLoader();

        foreach ($templates as $template) {
            $hasTemplate = $loader->exists($template);

            if ($hasTemplate) {
                return $template;
            }
        }

        return null;
    }

    private function getSuggestedColumnTemplate(string $template): string
    {
        $pattern = sprintf(self::SUGGESTION_PATTERN, preg_quote($this->templateDirectory, delimiter: '~'));
        preg_match($pattern, $template, $matches);

        $columnName = $matches['name'] ?? $template;
        $hasTwigExtension = str_ends_with($columnName, self::TWIG_EXTENSION);

        if (!$hasTwigExtension) {
            $columnName .= self::DEFAULT_TEMPLATE_EXTENSION;
        }

        $isBundleTemplate = ($matches['bundle'] ?? '') !== '';

        if ($isBundleTemplate) {
            return self::BUNDLE_COLUMN_DIRECTORY.$columnName;
        }

        return $this->getAppColumnDirectory().$columnName;
    }

    private function getAppColumnDirectory(): string
    {
        return $this->templateDirectory.'/column/';
    }

    /**
     * @throws \InvalidArgumentException if the name has a ".." segment
     */
    private function findColumnName(string $template): ?string
    {
        $columnDirectories = [
            self::BUNDLE_COLUMN_DIRECTORY,
            self::NATIVE_BUNDLE_COLUMN_DIRECTORY,
            $this->getAppColumnDirectory(),
        ];

        foreach ($columnDirectories as $columnDirectory) {
            $isInColumnDirectory = str_starts_with($template, $columnDirectory);

            if (!$isInColumnDirectory) {
                continue;
            }

            $columnName = substr($template, strlen($columnDirectory));
            $hasParentDirectorySegment = in_array(
                self::PARENT_DIRECTORY_SEGMENT,
                explode('/', $columnName),
                strict: true,
            );

            if ($hasParentDirectorySegment) {
                throw new \InvalidArgumentException(sprintf(
                    'Template "%s" has a "%s" segment. Use a path inside "%s" without it.',
                    $template,
                    self::PARENT_DIRECTORY_SEGMENT,
                    $columnDirectory,
                ));
            }

            return $columnName;
        }

        return null;
    }

    /**
     * @param list<string> $themes
     *
     * @return list<string>
     */
    private function getThemeNames(Environment $environment, array $themes): array
    {
        $themeNames = [];

        foreach (array_reverse($themes) as $theme) {
            $themeNames = [...$themeNames, ...$this->getChainThemeNames($environment, $theme)];
        }

        return array_values(array_unique($themeNames));
    }

    /**
     * @return list<string>
     */
    private function getChainThemeNames(Environment $environment, string $theme): array
    {
        $cacheKey = spl_object_id($environment)."\n".$theme;
        $isCached = array_key_exists($cacheKey, $this->chainThemeNames);

        if ($isCached) {
            return $this->chainThemeNames[$cacheKey];
        }

        $themeNames = [];

        foreach ($this->templateExtendsChain->get($environment, $theme) as $chainTemplate) {
            $themeName = $this->findThemeName($chainTemplate);

            if ($themeName !== null) {
                $themeNames[] = $themeName;
            }
        }

        return $this->chainThemeNames[$cacheKey] = $themeNames;
    }

    private function findThemeName(string $template): ?string
    {
        $pattern = sprintf(self::THEME_TEMPLATE_PATTERN, preg_quote($this->templateDirectory, delimiter: '~'));
        $isThemeTemplate = preg_match($pattern, $template, $matches) === 1;

        if (!$isThemeTemplate) {
            return null;
        }

        $themeName = $matches['name'];
        $isBlockOnlyTheme = str_starts_with($themeName, self::BLOCK_ONLY_THEME_PREFIX);

        if ($isBlockOnlyTheme) {
            return null;
        }

        $isBundleTheme = $matches['namespace'] === self::BUNDLE_NAMESPACE;
        $isIconTheme = preg_match(self::BUNDLE_ICON_THEME_PATTERN, $themeName) === 1;

        if ($isBundleTheme && $isIconTheme) {
            return null;
        }

        return $themeName;
    }
}
