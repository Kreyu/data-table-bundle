# Configuration

This bundle can be configured using the:

- `config/packages/kreyu_data_table.yaml` when using YAML configuration;
- `config/packages/kreyu_data_table.php` when using PHP configuration;

## Data table builder defaults

You can specify default values applied to **all the data tables** using the `defaults` node.

The defaults become the option defaults of [DataTableType](https://github.com/Kreyu/data-table-bundle/blob/main/src/Type/DataTableType.php).
Every data table type that extends `AbstractDataTableType` has `DataTableType` as its parent, so it gets them too.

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
    column_factory: kreyu_data_table.column.factory
    action_factory: kreyu_data_table.action.factory
    request_handler: Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface
    # defer data loading until after the page has loaded (requires Symfony UX Turbo)
    async: false
    # when async is enabled: "lazy" fetches when the table scrolls into view, "eager" right after load
    async_loading: lazy
    # query parameter names; {name} = the table name; a missing key keeps its default name
    parameter_names:
      page: page_{name}
      per_page: limit_{name}
      sort: sort_{name}
      filtration: filter_{name}
      personalization: personalization_{name}
      export: export_{name}
      column_visibility_group: column_visibility_group_{name}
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
            'column_factory' => 'kreyu_data_table.column.factory',
            'action_factory' => 'kreyu_data_table.action.factory',
            'request_handler' => RequestHandlerInterface::class,
            // defer data loading until after the page has loaded (requires Symfony UX Turbo)
            'async' => false,
            // when async is enabled: "lazy" fetches when the table scrolls into view, "eager" right after load
            'async_loading' => 'lazy',
            // query parameter names; {name} = the table name; a missing key keeps its default name
            'parameter_names' => [
                'page' => 'page_{name}',
                'per_page' => 'limit_{name}',
                'sort' => 'sort_{name}',
                'filtration' => 'filter_{name}',
                'personalization' => 'personalization_{name}',
                'export' => 'export_{name}',
                'column_visibility_group' => 'column_visibility_group_{name}',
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

::: warning
The top-level `kreyu_data_table.themes` key is deprecated since 0.12.0. Move its list to `defaults.themes`.
Until you do, the bundle copies it to `defaults.themes`, but only while `defaults.themes` is empty.
:::

::: warning
Keep `{name}` in every `parameter_names` value. A default without it gives every table the same parameter, so when one page shows two tables, paging, sorting or filtering one table changes the other too.
The [`parameter_names`](types/data-table.md#parameter-names) option lists the rules each name must follow.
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
