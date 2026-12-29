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
    # built-in theme (base, bootstrap_5, tabler, daisyui or tailwind), or the name of your theme in templates/data_table/theme/<name>.html.twig
    theme: base
    # icons for that theme: none, ux (Symfony UX Icons) or webfont (icon font CSS)
    icons: none
    # extra themes, applied after that theme; base.html.twig always comes first
    themes: []
    # your form themes for the table's forms (filters, search, export, personalization); they win over the data table theme
    form_themes: []
    column_factory: kreyu_data_table.column.factory
    action_factory: kreyu_data_table.action.factory
    request_handler: Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface
    # service that turns column, filter and action names into default labels; the default turns "firstName" into "First name"
    label_strategy: kreyu_data_table.label_strategy.sentence
    # format of date and date period columns, as in the PHP date() function
    date_format: 'd.m.Y'
    # format of date time columns
    date_time_format: 'd.m.Y H:i:s'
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
      # request that loads every matching row for "Select all"
      select_all: select_all_{name}
    batch:
      # false = ticked rows are forgotten when the page changes, and "Select all" for every matching row is off
      remember_selection: true
    sorting:
      enabled: true
      persistence_enabled: false
      # null = the bundle's cache adapter, if symfony/cache is installed
      persistence_adapter: null
      # null = your PersistenceSubjectProviderInterface alias, else the token storage provider if symfony/security-bundle is installed
      persistence_subject_provider: null
      # false = clicking a sorted column only toggles between ascending and descending
      clearable: true
    pagination:
      enabled: true
      persistence_enabled: false
      # null = the bundle's cache adapter, if symfony/cache is installed
      persistence_adapter: null
      # null = your PersistenceSubjectProviderInterface alias, else the token storage provider if symfony/security-bundle is installed
      persistence_subject_provider: null
      # rows on a page until the user picks another limit
      per_page: 25
      per_page_choices: [10, 25, 50, 100]
      # service used to create the Pagination object; decorate or replace it to customize pagination
      pagination_factory: kreyu_data_table.pagination.factory
      # how many page numbers are shown on each side of the current page in the pagination controls
      page_visible_range: 3
    filtration:
      enabled: true
      persistence_enabled: false
      # null = the bundle's cache adapter, if symfony/cache is installed
      persistence_adapter: null
      # null = your PersistenceSubjectProviderInterface alias, else the token storage provider if symfony/security-bundle is installed
      persistence_subject_provider: null
      form_factory: form.factory
      filter_factory: kreyu_data_table.filter.factory
    personalization:
      enabled: false
      persistence_enabled: false
      # null = the bundle's cache adapter, if symfony/cache is installed
      persistence_adapter: null
      # null = your PersistenceSubjectProviderInterface alias, else the token storage provider if symfony/security-bundle is installed
      persistence_subject_provider: null
      form_factory: form.factory
    exporting:
      enabled: true
      form_factory: form.factory
      exporter_factory: kreyu_data_table.exporter.factory
  # directory of your themes and column templates, relative to twig.default_path (usually templates/); can't be empty
  template_directory: data_table
  profiler:
    # how deep the profiler shows collected objects in debug mode; -1 = no limit
    max_depth: 3
```

```php [PHP]
<?php // config/packages/kreyu_data_table.php 

use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            // built-in theme (base, bootstrap_5, tabler, daisyui or tailwind), or the name of your theme in templates/data_table/theme/<name>.html.twig
            'theme' => 'base',
            // icons for that theme: none, ux (Symfony UX Icons) or webfont (icon font CSS)
            'icons' => 'none',
            // extra themes, applied after that theme; base.html.twig always comes first
            'themes' => [],
            // your form themes for the table's forms (filters, search, export, personalization); they win over the data table theme
            'form_themes' => [],
            'column_factory' => 'kreyu_data_table.column.factory',
            'action_factory' => 'kreyu_data_table.action.factory',
            'request_handler' => RequestHandlerInterface::class,
            // service that turns column, filter and action names into default labels; the default turns "firstName" into "First name"
            'label_strategy' => 'kreyu_data_table.label_strategy.sentence',
            // format of date and date period columns, as in the PHP date() function
            'date_format' => 'd.m.Y',
            // format of date time columns
            'date_time_format' => 'd.m.Y H:i:s',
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
                // request that loads every matching row for "Select all"
                'select_all' => 'select_all_{name}',
            ],
            'batch' => [
                // false = ticked rows are forgotten when the page changes, and "Select all" for every matching row is off
                'remember_selection' => true,
            ],
            'sorting' => [
                'enabled' => true,
                'persistence_enabled' => false,
                // null = the bundle's cache adapter, if symfony/cache is installed
                'persistence_adapter' => null,
                // null = your PersistenceSubjectProviderInterface alias, else the token storage provider if symfony/security-bundle is installed
                'persistence_subject_provider' => null,
                // false = clicking a sorted column only toggles between ascending and descending
                'clearable' => true,
            ],
            'pagination' => [
                'enabled' => true,
                'persistence_enabled' => false,
                // null = the bundle's cache adapter, if symfony/cache is installed
                'persistence_adapter' => null,
                // null = your PersistenceSubjectProviderInterface alias, else the token storage provider if symfony/security-bundle is installed
                'persistence_subject_provider' => null,
                // rows on a page until the user picks another limit
                'per_page' => 25,
                'per_page_choices' => [10, 25, 50, 100],
                // service used to create the Pagination object; decorate or replace it to customize pagination
                'pagination_factory' => 'kreyu_data_table.pagination.factory',
                // how many page numbers are shown on each side of the current page in the pagination controls
                'page_visible_range' => 3,
            ],
            'filtration' => [
                'enabled' => true,
                'persistence_enabled' => false,
                // null = the bundle's cache adapter, if symfony/cache is installed
                'persistence_adapter' => null,
                // null = your PersistenceSubjectProviderInterface alias, else the token storage provider if symfony/security-bundle is installed
                'persistence_subject_provider' => null,
                'form_factory' => 'form.factory',
                'filter_factory' => 'kreyu_data_table.filter.factory',
            ],
            'personalization' => [
                'enabled' => false,
                'persistence_enabled' => false,
                // null = the bundle's cache adapter, if symfony/cache is installed
                'persistence_adapter' => null,
                // null = your PersistenceSubjectProviderInterface alias, else the token storage provider if symfony/security-bundle is installed
                'persistence_subject_provider' => null,
                'form_factory' => 'form.factory',
            ],
            'exporting' => [
                'enabled' => true,
                'form_factory' => 'form.factory',
                'exporter_factory' => 'kreyu_data_table.exporter.factory',
            ],
        ],
        // directory of your themes and column templates, relative to twig.default_path (usually templates/); can't be empty
        'template_directory' => 'data_table',
        'profiler' => [
            // how deep the profiler shows collected objects in debug mode; -1 = no limit
            'max_depth' => 3,
        ],
    ]);
};
```
:::

::: tip
`theme` and `icons` build the start of the theme list. For example, `theme: tabler` with `icons: ux` gives `@KreyuDataTable/theme/tabler.html.twig` and `@KreyuDataTable/theme/tabler_icons_ux.html.twig`, followed by your `themes`.
Bootstrap 5 and Tabler get their own icon themes; the other themes, yours included, use the generic `icons_ux` or `icons_webfont`.
`icons: none` adds `@KreyuDataTable/theme/icons_none.html.twig`, which renders no icons.
With no config at all, tables use `base.html.twig` and `icons_none.html.twig`.
:::

::: tip
`theme: acme` uses your theme `templates/data_table/theme/acme.html.twig`. If the file is missing, the container build fails:
`Data table theme "acme" was not found. Create "templates/data_table/theme/acme.html.twig", or use one of the built-in themes: "base", "bootstrap_5", "tabler", "daisyui", "tailwind".`
Theme names use lowercase letters, digits and underscores. Other values, like a path, fail the container build too.
See [Theming](../docs/features/theming.md).
:::

::: tip
`twig.form_themes` lose to the data table theme inside the table's forms, so a widget you override there doesn't show up in a filter. List the form theme in `form_themes` instead. See [Your form themes](../docs/features/theming.md#your-form-themes).
:::

::: warning
Keep `{name}` in every `parameter_names` value. If a default leaves it out, every table gets the same parameter, so when one page shows two tables, paging, sorting or filtering one table changes the other too.
See [`parameter_names`](types/data-table.md#parameter-names) for the rules each name must follow.
:::

::: tip
When you leave `persistence_adapter` at `null`, the bundle uses its cache adapter, `kreyu_data_table.<feature>.persistence.adapter.cache`.
This also applies when you enable persistence on a single table, with an option like `sorting_persistence_enabled`.
It's provided only if the [Symfony Cache](https://symfony.com/doc/current/components/cache.html) component is installed. If the component is not installed, you'll have to specify an adapter manually if you wish to use the persistence.
:::

::: tip
When you leave `persistence_subject_provider` at `null`, the bundle uses the service aliased as `PersistenceSubjectProviderInterface`.
Without your own alias, that's `kreyu_data_table.persistence.subject_provider.token_storage`, provided only if the [Symfony Security](https://symfony.com/doc/current/security.html) component is installed.
If neither exists, you'll have to specify a subject provider manually if you wish to use the persistence.
To use your own provider everywhere, alias `PersistenceSubjectProviderInterface` to your service.
:::

## Template directory

Your themes and column templates live in one directory, `templates/data_table/` by default:

```
templates/data_table/
├── column/weight.html.twig                   # column template: 'template' => 'data_table/column/weight.html.twig'
├── theme/acme.html.twig                      # your theme: theme: acme
└── theme/bootstrap_5/column/number.html.twig # copy of a column template for tables on bootstrap_5
```

**Set `template_directory` to use another directory:**

::: code-group
```yaml [YAML]
# config/packages/kreyu_data_table.yaml
kreyu_data_table:
  template_directory: admin/data_table
```

```php [PHP]
<?php // config/packages/kreyu_data_table.php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'template_directory' => 'admin/data_table',
    ]);
};
```
:::

The path is relative to Twig's default path (`twig.default_path`, usually `templates/`).
Column templates then go in `templates/admin/data_table/column/`, and `theme: acme` reads `templates/admin/data_table/theme/acme.html.twig`.
See [Column templates](../docs/features/theming.md#column-templates) for how a table picks a column's template.
