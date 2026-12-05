<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\DependencyInjection;

use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/configuration
 */
class Configuration implements ConfigurationInterface
{
    public const BUILT_IN_THEMES = ['base', 'bootstrap_5', 'tabler', 'daisyui', 'tailwind'];

    public const DEFAULT_TEMPLATE_DIRECTORY = 'data_table';

    public const APP_THEME_TEMPLATE = '%s/theme/%s.html.twig';

    private const THEME_TEMPLATE = '@KreyuDataTable/theme/%s.html.twig';

    private const THEME_NAME_PATTERN = '~^[a-z0-9_]+$~';

    private const FALLBACK_THEME = 'base';

    private const NO_ICONS = 'none';

    private const NO_ICONS_THEME = 'icons_none';

    private const DEFAULT_ICON_THEME_PREFIX = 'icons';

    private const ICON_THEME_PREFIXES = [
        'bootstrap_5' => 'bootstrap_icons',
        'tabler' => 'tabler_icons',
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
            ->scalarNode('theme')
            ->info(sprintf(
                'Built-in theme ("%s"), or the name of your theme in "<template_directory>/theme/<name>.html.twig".',
                implode('", "', self::BUILT_IN_THEMES),
            ))
            ->defaultValue(self::FALLBACK_THEME)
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
            ->scalarNode('template_directory')
            ->info('Directory of your data table themes and column templates, relative to "twig.default_path".')
            ->defaultValue(self::DEFAULT_TEMPLATE_DIRECTORY)
            ->cannotBeEmpty()
            ->end()
            ->arrayNode('profiler')
            ->addDefaultsIfNotSet()
            ->children()
            ->integerNode('max_depth')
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

        /** @var mixed $theme */
        $theme = $defaults['theme'];

        /** @var string $icons */
        $icons = $defaults['icons'];

        /** @var list<string> $configuredThemes */
        $configuredThemes = $defaults['themes'];

        /** @var string $templateDirectory */
        $templateDirectory = $config['template_directory'];

        if (!is_string($theme)) {
            throw new \InvalidArgumentException(sprintf(
                'Data table theme name must be a string, "%s" given.',
                get_debug_type($theme),
            ));
        }

        $isThemeName = preg_match(self::THEME_NAME_PATTERN, $theme) === 1;

        if (!$isThemeName) {
            throw self::createInvalidThemeNameException($theme, $templateDirectory);
        }

        $defaults['themes'] = array_values(array_unique([
            ...self::getDefaultThemeTemplates($theme, $icons, $templateDirectory),
            ...$configuredThemes,
        ]));

        $config['defaults'] = $defaults;

        return $config;
    }

    private static function createInvalidThemeNameException(
        string $theme,
        string $templateDirectory,
    ): \InvalidArgumentException {
        return new \InvalidArgumentException(sprintf(
            'Data table theme name "%s" is invalid. Use the name of a file in "%s" without ".html.twig", in lowercase letters, digits and underscores, e.g. "acme".',
            $theme,
            $templateDirectory.'/theme/',
        ));
    }

    /**
     * @return list<string>
     */
    private static function getDefaultThemeTemplates(string $theme, string $icons, string $templateDirectory): array
    {
        $isBuiltInTheme = in_array($theme, self::BUILT_IN_THEMES, strict: true);
        $themeTemplate = sprintf(self::APP_THEME_TEMPLATE, $templateDirectory, $theme);

        if ($isBuiltInTheme) {
            $themeTemplate = sprintf(self::THEME_TEMPLATE, $theme);
        }

        if ($icons === self::NO_ICONS) {
            return [$themeTemplate, sprintf(self::THEME_TEMPLATE, self::NO_ICONS_THEME)];
        }

        $iconThemePrefix = self::ICON_THEME_PREFIXES[$theme] ?? self::DEFAULT_ICON_THEME_PREFIX;

        return [$themeTemplate, sprintf(self::THEME_TEMPLATE, $iconThemePrefix.'_'.$icons)];
    }
}
