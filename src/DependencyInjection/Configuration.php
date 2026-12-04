<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\DependencyInjection;

use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    private const THEME_TEMPLATE = '@KreyuDataTable/themes/%s.html.twig';

    private const FALLBACK_THEME = 'base';

    private const NO_ICONS = 'none';

    private const NO_ICONS_THEME = 'icons_none';

    private const DEFAULT_ICON_THEME_PREFIX = 'icons';

    private const ICON_THEME_PREFIXES = [
        'bootstrap_5' => 'bootstrap_icons',
        'tabler' => 'tabler_icons',
    ];

    private const BUNDLE_COLUMN_TEMPLATE_PATHS = [
        '@KreyuDataTable/themes/bootstrap_5.html.twig' => ['@KreyuDataTable/themes/bootstrap_5/column'],
        '@KreyuDataTable/themes/tabler.html.twig' => ['@KreyuDataTable/themes/tabler/column'],
        '@KreyuDataTable/themes/daisyui.html.twig' => ['@KreyuDataTable/themes/daisyui/column'],
        '@KreyuDataTable/themes/tailwind.html.twig' => ['@KreyuDataTable/themes/tailwind/column'],
    ];

    public function getConfigTreeBuilder(): TreeBuilder
    {
        /** @var TreeBuilder<'array'> $treeBuilder */
        $treeBuilder = new TreeBuilder('kreyu_data_table');

        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->validate()
            ->always()
            ->then(self::moveDeprecatedThemesToDefaults(...))
            ->end()
            ->validate()
            ->always()
            ->then(self::expandDefaultTheme(...))
            ->end()
            ->validate()
            ->always()
            ->then(self::addBundleColumnTemplatePaths(...))
        ;

        $rootNode
            ->children()
            ->arrayNode('themes')
            ->scalarPrototype()
            ->end()
            ->setDeprecated(
                'kreyu/data-table-bundle',
                '0.12.0',
                'The child node "%node%" at path "%path%" is deprecated, use "defaults.themes" instead.',
            )
            ->end()
            ->arrayNode('defaults')
            ->addDefaultsIfNotSet()
            ->children()
            ->enumNode('theme')
            ->values([null, 'base', 'bootstrap_5', 'tabler', 'daisyui', 'tailwind'])
            ->defaultNull()
            ->end()
            ->enumNode('icons')
            ->values([self::NO_ICONS, 'ux', 'webfont'])
            ->defaultValue(self::NO_ICONS)
            ->end()
            ->arrayNode('themes')
            ->scalarPrototype()
            ->end()
            ->defaultValue([])
            ->end()
            ->arrayNode('form_themes')
            ->scalarPrototype()
            ->end()
            ->defaultValue([])
            ->end()
            ->scalarNode('column_factory')
            ->defaultValue('kreyu_data_table.column.factory')
            ->end()
            ->scalarNode('action_factory')
            ->defaultValue('kreyu_data_table.action.factory')
            ->end()
            ->scalarNode('request_handler')
            ->defaultValue(RequestHandlerInterface::class)
            ->end()
            ->scalarNode('label_strategy')
            ->defaultValue('kreyu_data_table.label_strategy.sentence')
            ->end()
            ->booleanNode('async')
            ->defaultFalse()
            ->end()
            ->enumNode('async_loading')
            ->values(['lazy', 'eager'])
            ->defaultValue('lazy')
            ->end()
            ->arrayNode('parameter_names')
            ->addDefaultsIfNotSet()
            ->children()
            ->scalarNode('page')
            ->cannotBeEmpty()
            ->end()
            ->scalarNode('per_page')
            ->cannotBeEmpty()
            ->end()
            ->scalarNode('sort')
            ->cannotBeEmpty()
            ->end()
            ->scalarNode('filtration')
            ->cannotBeEmpty()
            ->end()
            ->scalarNode('personalization')
            ->cannotBeEmpty()
            ->end()
            ->scalarNode('export')
            ->cannotBeEmpty()
            ->end()
            ->scalarNode('column_visibility_group')
            ->cannotBeEmpty()
            ->end()
            ->scalarNode('cursor')
            ->cannotBeEmpty()
            ->end()
            ->end()
            ->end()
            ->arrayNode('sorting')
            ->addDefaultsIfNotSet()
            ->children()
            ->booleanNode('enabled')
            ->defaultTrue()
            ->end()
            ->booleanNode('persistence_enabled')
            ->defaultFalse()
            ->end()
            ->scalarNode('persistence_adapter')
            ->defaultNull()
            ->end()
            ->scalarNode('persistence_subject_provider')
            ->defaultNull()
            ->end()
            ->booleanNode('clearable')
            ->defaultTrue()
            ->end()
            ->end()
            ->end()
            ->arrayNode('pagination')
            ->addDefaultsIfNotSet()
            ->children()
            ->booleanNode('enabled')
            ->defaultTrue()
            ->end()
            ->booleanNode('persistence_enabled')
            ->defaultFalse()
            ->end()
            ->scalarNode('persistence_adapter')
            ->defaultNull()
            ->end()
            ->scalarNode('persistence_subject_provider')
            ->defaultNull()
            ->end()
            ->arrayNode('per_page_choices')
            ->integerPrototype()
            ->end()
            ->defaultValue([10, 25, 50, 100])
            ->end()
            ->scalarNode('pagination_factory')
            ->defaultValue('kreyu_data_table.pagination.factory')
            ->end()
            ->integerNode('page_visible_range')
            ->defaultValue(3)
            ->min(0)
            ->end()
            ->end()
            ->end()
            ->arrayNode('filtration')
            ->addDefaultsIfNotSet()
            ->children()
            ->booleanNode('enabled')
            ->defaultTrue()
            ->end()
            ->booleanNode('persistence_enabled')
            ->defaultFalse()
            ->end()
            ->scalarNode('persistence_adapter')
            ->defaultNull()
            ->end()
            ->scalarNode('persistence_subject_provider')
            ->defaultNull()
            ->end()
            ->scalarNode('filter_factory')
            ->defaultValue('kreyu_data_table.filter.factory')
            ->end()
            ->scalarNode('form_factory')
            ->defaultValue('form.factory')
            ->end()
            ->end()
            ->end()
            ->arrayNode('personalization')
            ->addDefaultsIfNotSet()
            ->children()
            ->booleanNode('enabled')
            ->defaultFalse()
            ->end()
            ->booleanNode('persistence_enabled')
            ->defaultFalse()
            ->end()
            ->scalarNode('persistence_adapter')
            ->defaultNull()
            ->end()
            ->scalarNode('persistence_subject_provider')
            ->defaultNull()
            ->end()
            ->scalarNode('form_factory')
            ->defaultValue('form.factory')
            ->end()
            ->end()
            ->end()
            ->arrayNode('exporting')
            ->addDefaultsIfNotSet()
            ->children()
            ->booleanNode('enabled')
            ->defaultTrue()
            ->end()
            ->scalarNode('exporter_factory')
            ->defaultValue('kreyu_data_table.exporter.factory')
            ->end()
            ->scalarNode('form_factory')
            ->defaultValue('form.factory')
            ->end()
            ->end()
            ->end()
            ->end()
            ->end()
            ->arrayNode('column_template_paths')
            ->useAttributeAsKey('theme')
            ->normalizeKeys(false)
            ->arrayPrototype()
            ->scalarPrototype()
            ->cannotBeEmpty()
            ->end()
            ->end()
            ->end()
            ->arrayNode('profiler')
            ->addDefaultsIfNotSet()
            ->children()
            ->scalarNode('max_depth')
            ->defaultValue(3)
            ->end()
            ->end()
            ->end()
            ->end()
        ;

        return $treeBuilder;
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private static function moveDeprecatedThemesToDefaults(array $config): array
    {
        /** @var array<string, mixed> $defaults */
        $defaults = $config['defaults'];

        /** @var list<string> $defaultThemes */
        $defaultThemes = $defaults['themes'] ?? [];

        /** @var list<string> $deprecatedThemes */
        $deprecatedThemes = $config['themes'] ?? [];

        if ($defaultThemes !== []) {
            return $config;
        }

        if ($deprecatedThemes === []) {
            return $config;
        }

        $defaults['themes'] = $deprecatedThemes;
        $config['defaults'] = $defaults;

        return $config;
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private static function expandDefaultTheme(array $config): array
    {
        /** @var array<string, mixed> $defaults */
        $defaults = $config['defaults'];

        /** @var string|null $theme */
        $theme = $defaults['theme'] ?? null;

        /** @var string $icons */
        $icons = $defaults['icons'] ?? self::NO_ICONS;

        /** @var list<string> $configuredThemes */
        $configuredThemes = $defaults['themes'] ?? [];

        $themes = array_values(array_unique([
            ...self::getDefaultThemeTemplates($theme, $icons),
            ...$configuredThemes,
        ]));

        if ($themes === []) {
            $themes = self::getDefaultThemeTemplates(self::FALLBACK_THEME, self::NO_ICONS);
        }

        $defaults['themes'] = $themes;
        $config['defaults'] = $defaults;

        return $config;
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private static function addBundleColumnTemplatePaths(array $config): array
    {
        /** @var array<string, list<string>> $columnTemplatePaths */
        $columnTemplatePaths = $config['column_template_paths'] ?? [];

        foreach (self::BUNDLE_COLUMN_TEMPLATE_PATHS as $theme => $bundlePaths) {
            $columnTemplatePaths[$theme] = [...$bundlePaths, ...($columnTemplatePaths[$theme] ?? [])];
        }

        $config['column_template_paths'] = $columnTemplatePaths;

        return $config;
    }

    /**
     * @return list<string>
     */
    private static function getDefaultThemeTemplates(?string $theme, string $icons): array
    {
        if ($theme === null) {
            return [];
        }

        $themeTemplate = sprintf(self::THEME_TEMPLATE, $theme);

        if ($icons === self::NO_ICONS) {
            return [$themeTemplate, sprintf(self::THEME_TEMPLATE, self::NO_ICONS_THEME)];
        }

        $iconThemePrefix = self::ICON_THEME_PREFIXES[$theme] ?? self::DEFAULT_ICON_THEME_PREFIX;

        return [$themeTemplate, sprintf(self::THEME_TEMPLATE, $iconThemePrefix.'_'.$icons)];
    }
}
