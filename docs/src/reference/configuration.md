# Configuration

This bundle can be configured using the:

- `config/packages/kreyu_data_table.yaml` when using YAML configuration;
- `config/packages/kreyu_data_table.php` when using PHP configuration;

## Data table builder defaults

You can specify default values applied to **all the data tables** using the `defaults` node.

[DataTableType](https://github.com/Kreyu/data-table-bundle/blob/main/src/Type/DataTableType.php) takes these defaults as its option defaults.
Every data table type that extends `AbstractDataTableType` has `DataTableType` as its parent, so it gets them too.
For options without an entry here, such as `translation_domain`, see [Setting data table options](../docs/usage.md#setting-data-table-options).

The given values represent the default ones, unless specifically stated otherwise:

::: code-group
```yaml [YAML]
# config/packages/kreyu_data_table.yaml
kreyu_data_table:
  defaults:
    # shipped theme: null, base, bootstrap_5, tabler, daisyui or tailwind
    theme: null
    # icons for that theme: none, ux (Symfony UX Icons) or webfont (icon font CSS)
    icons: none
    # extra themes, applied after the shipped theme; with nothing set, base.html.twig is used
    themes: []
    # your form themes for the table's forms (filters, search, export, personalization); they win over the data table theme
    form_themes: []
    column_factory: kreyu_data_table.column.factory
    action_factory: kreyu_data_table.action.factory
    request_handler: Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface
    # service that turns column, filter and action names into default labels; the default turns "firstName" into "First name"
    label_strategy: kreyu_data_table.label_strategy.sentence
    # defer data loading until after the page has loaded (requires Symfony UX Turbo)
    async: false
    # when async is enabled: "lazy" fetches when the table scrolls into view, "eager" right after load
    async_loading: lazy
    # query parameter names; {name} = the table name; keys you leave out keep their default names
    parameter_names:
      page: page_{name}
      per_page: limit_{name}
      sort: sort_{name}
      filtration: filter_{name}
      personalization: personalization_{name}
      export: export_{name}
      column_visibility_group: column_visibility_group_{name}
      # signed cursor of keyset pagination links
      cursor: cursor_{name}
    sorting:
      enabled: true
      persistence_enabled: false
      # if persistence is enabled and symfony/cache is installed, null otherwise 
      persistence_adapter: kreyu_data_table.sorting.persistence.adapter.cache
      # if persistence is enabled and symfony/security-bundle is installed, null otherwise 
      persistence_subject_provider: kreyu_data_table.persistence.subject_provider.token_storage
      # false = clicking a sorted column only toggles between ascending and descending
      clearable: true
    pagination:
      enabled: true
      persistence_enabled: false
      # if persistence is enabled and symfony/cache is installed, null otherwise 
      persistence_adapter: kreyu_data_table.pagination.persistence.adapter.cache
      # if persistence is enabled and symfony/security-bundle is installed, null otherwise 
      persistence_subject_provider: kreyu_data_table.persistence.subject_provider.token_storage
      per_page_choices: [10, 25, 50, 100]
      # service used to create the Pagination object; decorate or replace it to customize pagination
      pagination_factory: kreyu_data_table.pagination.factory
      # how many page numbers are shown on each side of the current page in the pagination controls
      page_visible_range: 3
    filtration:
      enabled: true
      persistence_enabled: false
      # if persistence is enabled and symfony/cache is installed, null otherwise 
      persistence_adapter: kreyu_data_table.filtration.persistence.adapter.cache
      # if persistence is enabled and symfony/security-bundle is installed, null otherwise 
      persistence_subject_provider: kreyu_data_table.persistence.subject_provider.token_storage
      form_factory: form.factory
      filter_factory: kreyu_data_table.filter.factory
    personalization:
      enabled: false
      persistence_enabled: false
      # if persistence is enabled and symfony/cache is installed, null otherwise 
      persistence_adapter: kreyu_data_table.personalization.persistence.adapter.cache
      # if persistence is enabled and symfony/security-bundle is installed, null otherwise 
      persistence_subject_provider: kreyu_data_table.persistence.subject_provider.token_storage
      form_factory: form.factory
    exporting:
      enabled: true
      form_factory: form.factory
      exporter_factory: kreyu_data_table.exporter.factory
  # directories searched for column templates, per theme template name; adds to the shipped themes' directories
  column_template_paths: {}
  profiler:
    # how deep the profiler serializes collected objects; -1 = no limit
    max_depth: 3
```

```php [PHP]
<?php // config/packages/kreyu_data_table.php 

use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            // shipped theme: null, base, bootstrap_5, tabler, daisyui or tailwind
            'theme' => null,
            // icons for that theme: none, ux (Symfony UX Icons) or webfont (icon font CSS)
            'icons' => 'none',
            // extra themes, applied after the shipped theme; with nothing set, base.html.twig is used
            'themes' => [],
            // your form themes for the table's forms (filters, search, export, personalization); they win over the data table theme
            'form_themes' => [],
            'column_factory' => 'kreyu_data_table.column.factory',
            'action_factory' => 'kreyu_data_table.action.factory',
            'request_handler' => RequestHandlerInterface::class,
            // service that turns column, filter and action names into default labels; the default turns "firstName" into "First name"
            'label_strategy' => 'kreyu_data_table.label_strategy.sentence',
            // defer data loading until after the page has loaded (requires Symfony UX Turbo)
            'async' => false,
            // when async is enabled: "lazy" fetches when the table scrolls into view, "eager" right after load
            'async_loading' => 'lazy',
            // query parameter names; {name} = the table name; keys you leave out keep their default names
            'parameter_names' => [
                'page' => 'page_{name}',
                'per_page' => 'limit_{name}',
                'sort' => 'sort_{name}',
                'filtration' => 'filter_{name}',
                'personalization' => 'personalization_{name}',
                'export' => 'export_{name}',
                'column_visibility_group' => 'column_visibility_group_{name}',
                // signed cursor of keyset pagination links
                'cursor' => 'cursor_{name}',
            ],
            'sorting' => [
                'enabled' => true,
                'persistence_enabled' => false,
                // if persistence is enabled and symfony/cache is installed, null otherwise
                'persistence_adapter' => 'kreyu_data_table.sorting.persistence.adapter.cache',
                // if persistence is enabled and symfony/security-bundle is installed, null otherwise
                'persistence_subject_provider' => 'kreyu_data_table.persistence.subject_provider.token_storage',
                // false = clicking a sorted column only toggles between ascending and descending
                'clearable' => true,
            ],
            'pagination' => [
                'enabled' => true,
                'persistence_enabled' => false,
                // if persistence is enabled and symfony/cache is installed, null otherwise
                'persistence_adapter' => 'kreyu_data_table.pagination.persistence.adapter.cache',
                // if persistence is enabled and symfony/security-bundle is installed, null otherwise
                'persistence_subject_provider' => 'kreyu_data_table.persistence.subject_provider.token_storage',
                'per_page_choices' => [10, 25, 50, 100],
                // service used to create the Pagination object; decorate or replace it to customize pagination
                'pagination_factory' => 'kreyu_data_table.pagination.factory',
                // how many page numbers are shown on each side of the current page in the pagination controls
                'page_visible_range' => 3,
            ],
            'filtration' => [
                'enabled' => true,
                'persistence_enabled' => false,
                // if persistence is enabled and symfony/cache is installed, null otherwise
                'persistence_adapter' => 'kreyu_data_table.filtration.persistence.adapter.cache',
                // if persistence is enabled and symfony/security-bundle is installed, null otherwise
                'persistence_subject_provider' => 'kreyu_data_table.persistence.subject_provider.token_storage',
                'form_factory' => 'form.factory',
                'filter_factory' => 'kreyu_data_table.filter.factory',
            ],
            'personalization' => [
                'enabled' => false,
                'persistence_enabled' => false,
                // if persistence is enabled and symfony/cache is installed, null otherwise
                'persistence_adapter' => 'kreyu_data_table.personalization.persistence.adapter.cache',
                // if persistence is enabled and symfony/security-bundle is installed, null otherwise
                'persistence_subject_provider' => 'kreyu_data_table.persistence.subject_provider.token_storage',
                'form_factory' => 'form.factory',
            ],
            'exporting' => [
                'enabled' => true,
                'form_factory' => 'form.factory',
                'exporter_factory' => 'kreyu_data_table.exporter.factory',
            ],
        ],
        // directories searched for column templates, per theme template name; adds to the shipped themes' directories
        'column_template_paths' => [],
        'profiler' => [
            // how deep the profiler serializes collected objects; -1 = no limit
            'max_depth' => 3,
        ],
    ]);
};
```
:::

::: tip
`theme` and `icons` build the start of the theme list. For example, `theme: tabler` with `icons: ux` gives `@KreyuDataTable/themes/tabler.html.twig` and `@KreyuDataTable/themes/tabler_icons_ux.html.twig`, followed by your `themes`.
Bootstrap 5 and Tabler get their own icon themes; the other themes use the generic `icons_ux` or `icons_webfont`.
`icons: none` adds `@KreyuDataTable/themes/icons_none.html.twig`, which renders no icons.
Without `theme`, `icons` has no effect. With no `theme` and no `themes`, tables use `base.html.twig` and `icons_none.html.twig`.
:::

::: tip
`twig.form_themes` lose to the data table theme inside the table's forms, so a widget you override there doesn't show up in a filter. List the form theme in `form_themes` instead. See [Your form themes](../docs/features/theming.md#your-form-themes).
:::

::: warning
`kreyu_data_table.themes` at the top level is deprecated since 0.12.0. Move its list to `defaults.themes`.
Until you do, the bundle copies it to `defaults.themes`, but only while `defaults.themes` is empty.
:::

::: warning
Keep `{name}` in every `parameter_names` value. If a default leaves it out, every table gets the same parameter, so when one page shows two tables, paging, sorting or filtering one table changes the other too.
See [`parameter_names`](types/data-table.md#parameter-names) for the rules each name must follow.
:::

::: tip
The default cache persistence adapters are provided only if the [Symfony Cache](https://symfony.com/doc/current/components/cache.html) component is installed.
If the component is not installed, then the default value equals null, meaning you'll have to specify an adapter manually if you wish to use the persistence.
:::

::: tip
The persistence subject providers are provided only if the [Symfony Security](https://symfony.com/doc/current/security.html) component is installed.
If the component is not installed, then the default value equals null, meaning you'll have to specify a subject provider manually if you wish to use the persistence.
To use your own provider everywhere, alias `PersistenceSubjectProviderInterface` to your service.
:::

## Column template paths

**List your app's column template directory under the base theme:**

::: code-group
```yaml [YAML]
# config/packages/kreyu_data_table.yaml
kreyu_data_table:
  column_template_paths:
    '@KreyuDataTable/themes/base.html.twig':
      - 'data_table/column'
```

```php [PHP]
<?php // config/packages/kreyu_data_table.php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'column_template_paths' => [
            '@KreyuDataTable/themes/base.html.twig' => [
                'data_table/column',
            ],
        ],
    ]);
};
```
:::

Columns can then name their template by its short name: `'template' => 'weight'` renders `templates/data_table/column/weight.html.twig`.
Every shipped theme extends `base.html.twig`, so this one entry covers Bootstrap 5, Tabler, daisyUI and Tailwind. Your own themes need to extend a shipped theme, or be used next to one.

> Files in that directory named like a bundle template, such as `number.html.twig`, replace it in every table. Themes' own copies still win over them.

**List the directories that hold your theme's column templates under its template name:**

::: code-group
```yaml [YAML]
# config/packages/kreyu_data_table.yaml
kreyu_data_table:
  column_template_paths:
    'themes/data_table.html.twig':
      - 'themes/data_table/column'
```

```php [PHP]
<?php // config/packages/kreyu_data_table.php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'column_template_paths' => [
            'themes/data_table.html.twig' => [
                'themes/data_table/column',
            ],
        ],
    ]);
};
```
:::

Write the theme name exactly as it appears in `themes`.
Files in these directories replace a column's template. The [Twig reference](twig.md#themed-column-templates) shows the path each file needs.

Themes also use the directories of every theme they extend with `{% extends %}`, after their own.
If `themes/data_table.html.twig` extends `@KreyuDataTable/themes/tabler.html.twig`, it looks in `themes/data_table/column`, then in Tabler's directory, then in Bootstrap 5's.

Shipped themes come with their own directories:

| Theme                                          | Directory                                  |
|------------------------------------------------|--------------------------------------------|
| `@KreyuDataTable/themes/bootstrap_5.html.twig` | `@KreyuDataTable/themes/bootstrap_5/column` |
| `@KreyuDataTable/themes/tabler.html.twig`      | `@KreyuDataTable/themes/tabler/column`      |
| `@KreyuDataTable/themes/daisyui.html.twig`     | `@KreyuDataTable/themes/daisyui/column`     |
| `@KreyuDataTable/themes/tailwind.html.twig`    | `@KreyuDataTable/themes/tailwind/column`    |

Entries for a shipped theme add your directories after the shipped one, so your copies win.
Within one theme, later directories win over earlier ones.
