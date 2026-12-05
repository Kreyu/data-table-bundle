# Twig 

## Functions

Each function renders one block of the table's themes, so overriding that block changes what it renders:

| Function                            | Renders block                                                  |
|-------------------------------------|----------------------------------------------------------------|
| `data_table()`                      | `data_table`                                                   |
| `data_table_table()`                | `table`                                                        |
| `data_table_action_bar()`           | `action_bar`                                                   |
| `data_table_header_row()`           | `header_row`                                                   |
| `data_table_value_row()`            | `value_row`                                                    |
| `data_table_column_label()`         | `column_header_label`                                          |
| `data_table_column_header()`        | `header` of the [column template](#column-templates)           |
| `data_table_column_value()`         | `value` of the column template                                 |
| `data_table_action()`               | `kreyu_data_table_action`, which renders `action_<block prefix>_control` |
| `data_table_pagination()`           | `pagination`                                                   |
| `data_table_filters_form()`         | `filters_form`                                                 |
| `data_table_personalization_form()` | `personalization_form`                                         |
| `data_table_export_form()`          | `export_form`                                                  |

Each of these functions passes `variables` to the block on top of the view's own variables.
Pass `themes` in `variables` to render that call, and everything it renders, with these themes instead of the table's. `base.html.twig` is added in front, and later calls use the table's own themes again.
Empty values are ignored; any other value that isn't a list throws a `Twig\Error\RuntimeError`.

### `data_table`

**Usage**: `data_table(data_table_view, variables)`

Renders the HTML of a complete data table, with action bar, filtration, pagination, etc.

```twig
{{ data_table(data_table, { 'title': 'Products' }) }}
```

You will mostly use this helper for prototyping or if you use custom theme.
If you need more flexibility in rendering the data table, you should use the other helpers
to render individual parts of the data table instead.

### `data_table_table`

**Usage**: `data_table_table(data_table_view, variables)`

Renders the HTML of the data table.

### `data_table_action_bar`

**Usage**: `data_table_action_bar(data_table_view, variables)`

Renders the HTML of the data table action bar, which includes the title, search, filtration, exporting and personalization features. See [Action bar blocks](#action-bar-blocks).

### `data_table_header_row`

**Usage**: `data_table_header_row(header_row_view, variables)`

Renders the header row of the data table.

### `data_table_value_row`

**Usage**: `data_table_value_row(value_row_view, variables)`

Renders the value row of the data table.

### `data_table_column_label`

**Usage**: `data_table_column_label(column_header_view, variables)`

Renders the label of the column. This takes care of all the label translation logic under the hood.

### `data_table_column_header`

**Usage**: `data_table_column_header(column_header_view, variables)`

Renders the [column template's](#column-templates) `header` block.
The bundle's templates render the theme's `column_header` block there. It shows the same label as `data_table_column_label()`,
and adds the sorting link and the [header filter](../docs/features/filtering.md#column-header-filters).

### `data_table_column_value`

**Usage**: `data_table_column_value(column_value_view, variables)`

Renders the [column template's](#column-templates) `value` block.
The value is already read from the row data based on the column's configuration (e.g. a `Project` entity's formatted `name`).

### `data_table_action`

**Usage**: `data_table_action(action_view, variables)`

Renders one action through its `action_<block prefix>_control` block. Without that block, the parent type's block renders it: `base` has no `action_button_control`, so button actions render `action_link_control` there.
Renders nothing when the action's `visible` variable is `false`.

### `data_table_filters_form`

**Usage**: `data_table_filters_form(form, variables)`

Renders the filters form. Accepts both the `FormInterface` and `FormView`.
If given value is instance of `FormInterface`, the `createView()` method will be called.

### `data_table_personalization_form`

**Usage**: `data_table_personalization_form(form, variables)`

Renders the personalization form. Accepts both the `FormInterface` and `FormView`.
If given value is instance of `FormInterface`, the `createView()` method will be called.

### `data_table_export_form`

**Usage**: `data_table_export_form(form, variables)`

Renders the export form. Accepts both the `FormInterface` and `FormView`.
If given value is instance of `FormInterface`, the `createView()` method will be called.

> The three form functions pass only `variables` and `form` to their block, without the table's own variables.

### `data_table_pagination`

**Usage**: `data_table_pagination(pagination_view, variables)`

Renders the pagination controls.

Additionally, accepts the data table view as a first argument.
In this case, the pagination view is extracted from the data table view "pagination" variable.
That variable is `null` with pagination disabled, or while the rows are still to be loaded (`async_deferred`), and the function then throws a `Twig\Error\RuntimeError`.

### `data_table_pagination_url`

**Usage**: `data_table_pagination_url(data_table_view, page)`

Returns the URL of the given page number. The URL keeps the current filters, sorting, per-page limit and column group.
On [keyset](../docs/features/pagination.md#keyset-pagination) tables, the URLs of the previous and next page also carry the signed cursor. Other bundle URLs never carry it.

### `data_table_url_query_parameters`

**Usage**: `data_table_url_query_parameters(data_table_view, except = [])`

Returns the query parameters a request back to the table must carry: the current request's query, with the table's state on top.
Query parameters the table doesn't own (`?tab=x`, other tables' state) stay in. The keyset cursor and its signature are left out.
Built-in themes render them as hidden inputs in the filter form and the select forms, so submitting a form keeps them.

Pass the names of parameters your form sends itself in `except`, so they aren't sent twice:

```twig
{% set parameters = data_table_url_query_parameters(data_table, except: [data_table.vars.per_page_parameter_name]) %}
```

### `data_table_column_sort_url`

**Usage**: `data_table_column_sort_url(data_table_view, column_header_view)`

Returns the URL that sorts by the given column in its next direction: unsorted → `asc` → `desc` → unsorted.
With [`sorting_clearable`](types/data-table.md#sorting-clearable) set to `false`, `desc` goes back to `asc`.
The URL drops the current sorting and goes back to the first page. Pass a list of column header views to sort by several columns.

### `data_table_filter_clear_url`

**Usage**: `data_table_filter_clear_url(data_table_view, filter_view)`

Returns the URL with the given filter cleared: its value, and its operator if the operator is selectable. The URL goes back to the first page.
Pass a list of filter views to clear several filters at once.

### `data_table_theme_block`

**Usage**: `data_table_theme_block(data_table_view, block_name, resetAttr = false)`

Renders the block from the data table's last theme that defines it, with the current template variables.
`resetAttr = true` renders it with an empty `attr`. Throws a `Twig\Error\RuntimeError` when no theme defines the block.

Use it in templates outside the table's themes: column templates and your pages. Inside a theme, plain `block()` already reaches every theme of the table, see [Theme order](../docs/features/theming.md#theme-order).

## Tags

### `data_table_theme`

**Usage**: `{% data_table_theme data_table_view theme1 theme2 %}` or `{% data_table_theme data_table_view with [themes] only %}`

Adds themes after the table's own. Every later render of that table uses them.
`with` takes a list expression. `only` drops the table's themes and keeps `base.html.twig` plus the given ones. `_self` uses the current template as a theme:

```twig
{% data_table_theme products 'data_table/theme/_group_totals.html.twig' %}

{{ data_table(products) }}
```

See [Per-table themes](../docs/features/theming.md#per-table-themes).

## Column templates

Each column renders from its own Twig template, set by the column's [`template`](types/column/column.md#template) option.
`data_table_column_header()` renders the template's `header` block, and `data_table_column_value()` renders its `value` block.

The bundle's templates are in `@KreyuDataTable/column/`, one per type and named after it: `column.html.twig`, `number.html.twig`, `date_time.html.twig` and so on.
Their `header` block renders the theme's `column_header` block, which renders `column_header_label` and `column_header_filter`.
If the column template defines a `label` block, `column_header_label` renders it instead of the translated label. The column template's name is in the `column_template` variable.

### Themed column templates

A theme's copy of a column template sits next to the theme, in `theme/<theme>/column/`, named like the template it replaces:

| Column `template`                            | Copy for tables on `bootstrap_5`, first match wins                                                                           |
|----------------------------------------------|------------------------------------------------------------------------------------------------------------------------------|
| `@KreyuDataTable/column/number.html.twig`    | `templates/data_table/theme/bootstrap_5/column/number.html.twig`, then `@KreyuDataTable/theme/bootstrap_5/column/number.html.twig` |
| `data_table/column/weight.html.twig`         | `templates/data_table/theme/bootstrap_5/column/weight.html.twig`                                                             |
| `data_table/column/admin/weight.html.twig`   | `templates/data_table/theme/bootstrap_5/column/admin/weight.html.twig`                                                       |

Themes are tried from the table's last theme to its first, and each theme before the themes it extends. Tables on `tabler` find Bootstrap's copies because `tabler.html.twig` extends `bootstrap_5.html.twig`.
Without a copy, the column renders its `template` as is.
If that doesn't exist either, rendering fails with a `Twig\Error\LoaderError` that lists every path it tried.
See [Column templates](../docs/features/theming.md#column-templates) for the whole lookup.

In your templates, `{% extends '@KreyuDataTable/column/number.html.twig' %}` renders the copy of the table's theme, so one template works on every theme.

::: warning
Columns no longer render the `column_value`, `column_<type>_value`, `column_<type>_header`, `kreyu_data_table_column_value` and `kreyu_data_table_column_header` theme blocks. If your theme still defines one, it's ignored.
Move column markup to a column template's `value` or `header` block.
:::

### `icon`

`icon` renders the icons of actions and of the [icon column](types/column/icon.md).
[Icon themes](../docs/features/theming.md#icon-themes) define it. `icons_none.html.twig` defines it empty, so no icons render.
Don't define `icon` in a theme that others extend: themes are searched from last to first, and the inherited block would hide the icon theme.

### `action_control`

`action_control` renders an action's icon and label inside its button or link.
With the [`icon_only`](types/action/button.md#icon-only) option, the label goes into a `<span>` with the `icon_only_label_attr` attributes. Built-in themes set its class to `sr-only` (daisyUI, Tailwind) or `visually-hidden` (Bootstrap 5, Tabler); `base` sets none:

```twig
{% block action_control %}
    {% with { icon_only_label_attr: { class: 'screen-reader-text' } } %}
        {{ parent() }}
    {% endwith %}
{% endblock %}
```

## Action bar blocks

**`action_bar` renders everything above the table.** It decides which parts show: title and toolbar, active filter chips and batch action bar, in this order.
Override one block to change one part:

| Block                                              | Renders                                                                                                   |
|----------------------------------------------------|-----------------------------------------------------------------------------------------------------------|
| `action_bar`                                       | The blocks below. Sets `display_toolbar`, `display_search`, `display_filters`, `display_export_action` and `display_column_visibility_group_selector` for them. |
| `action_bar_header`                                | Title and toolbar. Only with a title or at least one toolbar item.                                        |
| `action_bar_title`                                 | Title `<h2>`.                                                                                             |
| `action_bar_toolbar`                               | Toolbar: column group select, search, filters, global actions, export and personalization.                |
| `column_visibility_group_selector`                 | Column group select. Only with two or more column visibility groups.                                      |
| `select_form`                                      | Form with one `<select>` that submits on change. Renders the column group select and the per-page select. Reads `choices`, `selected_choice`, `select_attr` and `form_attr`. Keeps the [`data_table_url_query_parameters`](#data-table-url-query-parameters) as hidden inputs. |
| `action_search`                                    | Inputs of the search filters, then `action_search_submit`, then their validation errors. Each input has `data-testid="kreyu-search-input"`. |
| `action_search_submit`                             | Search button (`data-testid="kreyu-search-submit"`). Submits the filter form. Its content is `action_search_submit_icon`: "Search" in `base`, a magnifier icon in the other themes. |
| `action_export`                                    | Export button and its dialog with the export form.                                                        |
| `action_personalize`                               | Personalization button and its dialog with the personalization form.                                      |
| `action_filter`                                    | **Filters** button and the filters dialog with the filter form, through `toolbar_dialog`. The button shows `active_non_search_filter_count`; the dialog opens on page load when `has_invalid_non_search_filters` is `true`. Without dialog filters it renders only the hidden filter form that search and header filters submit. |
| `action_filter_icon`                               | Icon of the **Filters** button. Empty in `base`, which shows the "Filters" label instead.                 |
| `toolbar_dialog`                                   | Button and `<dialog>` of `action_filter`, `action_export` and `action_personalize`. Reads `dialog_name`, `dialog_title`, `dialog_body`, `dialog_icon`, `dialog_badge`, `dialog_open` and `dialog_size`. The `<dialog>` has `closedby="any"`, so Esc and a click on the backdrop close it. |
| `toolbar_dialog_content`                           | Inside that `<dialog>`: heading, form and close button.                                                   |
| `active_filters`                                   | Chips of the active filters.                                                                              |
| `filter_clear_all_button`                          | Chip that clears all filters. Its icon is `filter_clear_all_button_icon`.                                 |
| `filter_clear_button`                              | Chip of one active filter. Its value is `filter_clear_button_value`, its icon `filter_clear_button_icon`. |
| `batch_action_bar`                                 | Selected count and batch actions. Hidden until a row is selected.                                         |
| `batch_action_bar_title`                           | Selected count.                                                                                           |
| `batch_action_bar_actions`                         | Batch actions.                                                                                            |
| `filters_form`                                     | Filter form, rendered by `data_table_filters_form()`. Its fields render in `filtration_form_content`: a `<div>` with `filtration_form_row` for each filter, then `filtration_form_footer`. |
| `filtration_form_footer`                           | Footer of the filter form (`data-testid="kreyu-filters-footer"`): `filtration_form_clear`, while a filter is active, then `filtration_form_submit`. |
| `filtration_form_clear`                            | **Clear all filters** link (`data-testid="kreyu-filters-clear"`).                                         |
| `filtration_form_submit`                           | **Filter** button (`data-testid="kreyu-filters-submit"`). Submits the filter form into the table's Turbo frame. |
| `kreyu_data_table_filter_data_row`                 | Form theme block for one filter of the filters dialog: label, fields and the filter's errors (`form_errors(form)`). |
| `export_form`                                      | Export form, rendered by `data_table_export_form()`. It renders `export_form_fields` and `export_form_submit`. |
| `export_form_fields`                               | Fields of the export form.                                                                                |
| `export_form_submit`                               | Submit button of the export form.                                                                         |
| `personalization_form`                             | Personalization form, rendered by `data_table_personalization_form()`. It renders `personalization_form_help`, `personalization_form_columns` and `personalization_form_submit`. |
| `personalization_form_help`                        | Help text above the column lists.                                                                         |
| `personalization_form_columns`                     | Visible and hidden column lists. Renders `personalization_form_column_list` for each, with `visible` and `column_list_title` set. |
| `personalization_form_column_list`                 | One list: a `<fieldset>` with `column_list_title` as its legend, then `personalization_form_column_list_items`. |
| `personalization_form_column_list_items`           | The `<ul>` of one list. The personalization controller moves columns between the two.                    |
| `personalization_form_submit`                      | Submit button of the personalization form.                                                                |
| `kreyu_data_table_personalization_column_data_row` | Form theme block for one column in the personalization form's visible or hidden list.                     |

**Set these variables with `{% with %}` in the named block to add attributes** without copying its markup.
Your attributes come first. The bundle adds its own (`data-testid`, Stimulus attributes) unless you set the same key. Set a key to `false` to drop it.

| Variable                                      | Block                                              | Rendered on                                                              |
|-----------------------------------------------|----------------------------------------------------|--------------------------------------------------------------------------|
| `action_bar_header_attr`                      | `action_bar_header`                                | `<div>` around title and toolbar. Not rendered unless set.               |
| `action_bar_title_attr`                       | `action_bar_title`                                 | Title `<h2>`                                                             |
| `action_bar_toolbar_attr`                     | `action_bar_toolbar`                               | Toolbar `<div>`                                                          |
| `toolbar_column_visibility_group_attr`        | `action_bar_toolbar`                               | `<fieldset>` around the column group select. `false` → no fieldset and no legend. |
| `select_attr`                                 | `column_visibility_group_selector`                 | Column group `<select>`                                                  |
| `toolbar_search_attr`                         | `action_bar_toolbar`                               | `<div>` around the search inputs. `false` → no `<div>`.                  |
| `toolbar_global_actions_attr`                 | `action_bar_toolbar`                               | `<div>` around the global actions. `false` → no `<div>`.                 |
| `action_search_group_attr`                    | `action_search`                                    | `<div>` around the search inputs and button, above their errors. Not rendered unless set. |
| `action_search_attr`                          | `action_search`                                    | Each search input                                                        |
| `action_search_submit_attr`                   | `action_search_submit`                             | Search button                                                            |
| `dialog_wrapper_attr`                         | `toolbar_dialog`                                   | `<div>` around the button and the dialog                                 |
| `dialog_button_attr`                          | `toolbar_dialog`                                   | Button that opens the dialog (`data-testid="kreyu-<dialog_name>-button"`) |
| `dialog_badge_attr`                           | `toolbar_dialog`                                   | `<span>` with `dialog_badge` in the button (`data-testid="kreyu-<dialog_name>-count"`). Not rendered while `dialog_badge` is 0. |
| `dialog_attr`                                 | `toolbar_dialog`                                   | `<dialog>`                                                               |
| `dialog_icon_only`                            | `toolbar_dialog`                                   | `true` → the button shows the `dialog_icon` block instead of the title, and its `aria-label` is the title with the badge count: `Filters (2)`. |
| `dialog_open`                                 | `toolbar_dialog`                                   | `true` → the dialog opens as a modal when the page loads, through the `dialog` controller's `open` value. |
| `dialog_size`                                 | `toolbar_dialog`                                   | `sm`, `lg`, `xl` or `full`, as the modal action `size` option. `action_filter` sets `lg`. `base` ignores it. |
| `filtration_form_body_attr`                   | `filtration_form_content`                          | `<div>` around the fields `<div>`. Not rendered unless set; `bootstrap_5` and `tabler` set `modal-body`. |
| `filtration_form_footer_attr`                 | `filtration_form_footer`                           | Footer `<div>`                                                           |
| `filtration_form_clear_attr`                  | `filtration_form_clear`                            | **Clear all filters** link                                               |
| `batch_action_bar_attr`                       | `batch_action_bar`                                 | Bar `<div>`                                                              |
| `wrapper_tag`, `wrapper_attr`                 | `batch_action_bar_title`                           | Element around the count. `p` by default.                                |
| `counter_attr`                                | `batch_action_bar_title`                           | `<span>` with the count                                                  |
| `personalization_form_help_attr`              | `personalization_form_help`                        | Help `<p>`                                                               |
| `personalization_form_columns_attr`           | `personalization_form_columns`                     | `<div>` around both lists. Not rendered unless set.                      |
| `personalization_form_column_list_items_attr` | `personalization_form_column_list_items`           | `<ul>` of one list                                                       |
| `row_attr`                                    | `kreyu_data_table_personalization_column_data_row` | `<li>` of one column                                                     |

```twig
{% block action_bar_toolbar %}
    {% with {
        action_bar_toolbar_attr: { class: 'toolbar' },
        toolbar_search_attr: false,
    } %}
        {{ parent() }}
    {% endwith %}
{% endblock %}
```

> `bootstrap_5` and `tabler` render their own action bar. Of these variables, only `select_attr`, `action_search_attr`, `action_search_submit_attr`, the `dialog_*` variables of the filters dialog and the `filtration_form_*` variables apply to them. Their export and personalization dialogs are Bootstrap modals.

::: warning
Keep the `data-kreyu--data-table-bundle--*` attributes when you override these blocks. The `batch`, `dialog` and `personalization` controllers find their elements through them.
:::

## Replacing the renderer

Every function above calls a method of the `kreyu_data_table.twig.renderer` service,
which implements `DataTableRendererInterface`. Decorate it to change how a part of the data table renders:

```php
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableRendererInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Twig\Environment;

#[AsDecorator('kreyu_data_table.twig.renderer')]
class DataTableRenderer implements DataTableRendererInterface
{
    public function __construct(
        private DataTableRendererInterface $inner,
    ) {
    }

    public function renderColumnValue(Environment $environment, ColumnValueView $view, array $variables = []): string
    {
        // change the variables or the output here
        return $this->inner->renderColumnValue($environment, $view, $variables);
    }

    // forward every other method to $this->inner
}
```

To replace it completely, implement the interface and register your class under the `kreyu_data_table.twig.renderer` id.

::: warning
Don't inject the `twig` service into a decorator. Twig creates the renderer while it builds itself,
so the injection is a circular reference. Use the `Environment` every render method gets as its first argument.
:::

## Variables

Certain types may define even more variables, and some variables here only really apply to certain types.
To know the exact variables available for each type, check out the code of the templates used by your data table theme.

::: warning The type classes are constantly changing before the stable release!
Check source code of the type class to make sure of the variables exposed to the template.
:::

### Data table variables

The following variables are common to every data table type:

| Variable                         | Usage                                                                                                                                  |
|----------------------------------|----------------------------------------------------------------------------------------------------------------------------------------|
| `themes`                         | Themes to apply for the data table, `base.html.twig` first.                                                                            |
| `form_themes`                    | From the [`form_themes`](types/data-table.md#form-themes) option. Applied after the theme's own form themes in every form of the table. |
| `name`                           | Name of the data table.                                                                                                                |
| `turbo_frame_id`                 | `id` of the table's `<turbo-frame>`: `kreyu_data_table_<name>`. Built-in themes set it as `data-turbo-frame` on the table's links and forms. |
| `title`                          | Title of the data table                                                                                                                |
| `title_translation_parameters`   | Parameters used in title translation.                                                                                                  |
| `translation_domain`             | Translation domain used in translatable strings in the data table.  If `false`, the translation is disabled.                           |
| `pagination_enabled`             | If `true`, the pagination feature is enabled.                                                                                          |
| `sorting_enabled`                | If `true`, the sorting feature is enabled.                                                                                             |
| `sorting_clearable`              | From the [`sorting_clearable`](types/data-table.md#sorting-clearable) option. `false` → columns sorted `desc` go back to `asc` instead of unsorted. |
| `per_page_choices`               | From the [`per_page_choices`](types/data-table.md#per-page-choices) option. Rendered by the per-page select; empty → no select.       |
| `filtration_enabled`             | If `true`, the filtration feature is enabled.                                                                                          |
| `personalization_enabled`        | If `true`, the personalization feature is enabled.                                                                                     |
| `exporting_enabled`              | If `true`, the exporting feature is enabled.                                                                                           |
| `is_async`                       | `true` if the [`async`](types/data-table.md#async) option is on.                                                                       |
| `async_loading`                  | `lazy` or `eager`, from the [`async_loading`](types/data-table.md#async-loading) option. Rendered as the Turbo frame's `loading`.     |
| `async_deferred`                 | `true` while the rows are still to be loaded: the table is async and this request is not its Turbo frame request. No query runs then. |
| `page_parameter_name`            | Name of the parameter that holds the current page number.                                                                              |
| `per_page_parameter_name`        | Name of the parameter that holds the pagination per page limit.                                                                        |
| `sort_parameter_name`            | Name of the parameter that holds the sorting data array (e.g. `[{sort_parameter_name}][field]`, `[{sort_parameter_name}][direction]`). |
| `filtration_parameter_name`      | Name of the parameter that holds the filtration form data.                                                                             |
| `personalization_parameter_name` | Name of the parameter that holds the personalization form data.                                                                        |
| `export_parameter_name`          | Name of the parameter that holds the export form data.                                                                                 |
| `column_visibility_group_parameter_name` | Name of the parameter that holds the selected column visibility group.                                                         |
| `cursor_parameter_name`          | Name of the parameter that holds the signed [keyset](../docs/features/pagination.md#keyset-pagination) cursor.                         |
| `column_visibility_groups`       | Column visibility groups, name → label. Rendered by the `column_visibility_group_selector` block when there are two or more.          |
| `column_visibility_group`        | Name of the selected column visibility group; `null` if the table defines none.                                                        |
| `has_active_filters`             | If at least one filter is active, this value will equal `true`.                                                                        |
| `has_active_non_search_filters`  | `true` if a filter of the filters dialog is active (not a search or header filter).                                                     |
| `active_non_search_filter_count` | Number of active filters in the filters dialog. The **Filters** button shows it.                                                       |
| `has_invalid_non_search_filters` | `true` if a submitted filter of the filters dialog is invalid. The dialog then opens when the page loads. Set only when filtration is enabled. |
| `has_header_filters`             | `true` if a visible column renders a filter in its header. Set only when filtration is enabled.                                        |
| `filtration_data`                | Filtration data with the applied filter values.                                                                                        |
| `sorting_data`                   | Sorting data with the applied sorting values.                                                                                          |
| `header_row`                     | Header row view.                                                                                                                       |
| `value_rows`                     | Value row views. Empty while `async_deferred` is `true`.                                                                               |
| `pagination`                     | [Pagination view](#pagination-variables). `null` if pagination is disabled or while `async_deferred` is `true`.                        |
| `actions`                        | Global actions defined for the data table.                                                                                             |
| `batch_actions`                  | Batch action views, rendered in the batch action bar.                                                                                  |
| `has_batch_actions`              | `true` if the data table has at least one batch action. The root element then gets the `batch` Stimulus controller.                   |
| `filters`                        | Filters defined for the data table. Empty if filtration is disabled.                                                                   |
| `exporters`                      | Exporters defined for the data table.                                                                                                  |
| `column_count`                   | Holds count of the visible columns, respecting the personalization.                                                                    |
| `filtration_form`                | Holds an instance of the filtration form view. Set only when filtration is enabled and `async_deferred` is `false`.                    |
| `personalization_form`           | Holds an instance of the personalization form view. Set only when personalization is enabled and `async_deferred` is `false`.          |
| `export_form`                    | Holds an instance of the export form view. Set only when exporting is enabled and `async_deferred` is `false`.                         |
| `url_query_parameters`           | Query parameters of the current state: filters, page, per-page limit, sorting and column group. Empty while `async_deferred` is `true`. The bundle's URLs and forms keep them; see [`data_table_url_query_parameters`](#data-table-url-query-parameters). |
| `data_table`                     | Data table view itself.                                                                                                                |

**While `async_deferred` is `true`, the table renders the `async_placeholder` block** instead of its content.
`base` shows a `<progress>` bar. Override the block in your theme to show something else:

```twig
{% block async_placeholder %}
    <p class="loading">{{ 'Loading'|trans({}, 'KreyuDataTable') }}</p>
{% endblock %}
```

### Pagination variables

The `pagination` view of a data table, available in the `pagination_*` blocks:

| Variable                        | Usage                                                                                                  |
|---------------------------------|--------------------------------------------------------------------------------------------------------|
| `data_table`                    | Data table view. Pass it to `data_table_pagination_url()`.                                             |
| `page_parameter_name`           | Name of the parameter that holds the current page number.                                              |
| `current_page_number`           | Current page number, from 1.                                                                           |
| `current_page_item_count`       | Number of rows on the current page.                                                                    |
| `total_item_count`              | Number of rows on all pages. `null` with [`keyset_without_count`](types/data-table.md#keyset-without-count). |
| `item_number_per_page`          | Per-page limit; `null` = all rows.                                                                     |
| `page_count`                    | Number of pages. `null` with `keyset_without_count`.                                                   |
| `has_previous_page`             | `true` above page 1.                                                                                   |
| `has_next_page`                 | `true` if a next page exists. Also set without the count.                                              |
| `first_visible_page_number`     | First page number link. Equals `current_page_number` when `page_count` is `null`.                      |
| `last_visible_page_number`      | Last page number link. Equals `current_page_number` when `page_count` is `null`.                       |
| `current_page_first_item_index` | Position of the page's first row, from 1.                                                              |
| `current_page_last_item_index`  | Position of the page's last row.                                                                       |
| `next_page_cursor`              | Cursor of the next page on [keyset](../docs/features/pagination.md#keyset-pagination) tables; `null` otherwise. |
| `previous_page_cursor`          | Cursor of the previous page on keyset tables; `null` otherwise. Links to page 1 don't use it.          |

**Theme blocks that read `page_count` or `total_item_count` must handle `null`.** `base` then shows `Showing %current_page_first_item_index% - %current_page_last_item_index%`, hides the page numbers and the last-page link, and shows the controls when `has_previous_page or has_next_page`:

```twig
{% block pagination_counters_message %}
    {% if total_item_count is null %}
        {{ current_page_first_item_index }}–{{ current_page_last_item_index }}
    {% else %}
        {{ parent() }}
    {% endif %}
{% endblock %}
```

### Value row variables

Each item of `value_rows`:

| Variable      | Usage                                                                                                                       |
|---------------|-----------------------------------------------------------------------------------------------------------------------------|
| `attr`        | Attributes of the row `<tr>`.                                                                                               |
| `row_type`    | `value`; `group_header` or `group_footer` for a [group](../docs/features/grouping.md)'s header or footer (blocks `table_body_row_group_header`, `table_body_row_group_footer`; the footer block is empty in `base`). |
| `group_value` | Group rows only: the group value.                                                                                           |
| `group_rows`  | Group rows only: the group's value rows on the current page. Read each row's `data` for [group totals](../docs/features/grouping.md#group-totals). |
| `group_label` | Group rows only: the group value ready to print. Dates stay dates, and `base` prints them in the request's locale, with the time unless `group_label_has_time` is `false`. `group_label_has_time` is `null` for other labels. Enums become their case name. Translatable values stay as they are, and `base` translates them. |
| `row_details` | Value rows only: `null` without the [`row_details`](../docs/features/row-details.md) option. Otherwise `id`, `url`, `template_path` and `template_vars` of the details row, rendered by the `table_body_row_details` block. |

### Column header variables

The following variables are common to every column type header:

| Variable                 | Usage                                                                                                                                  |
|--------------------------|----------------------------------------------------------------------------------------------------------------------------------------|
| `name`                   | Name of the column.                                                                                                                    |
| `column`                 | Column view.                                                                                                                           |
| `row`                    | Header row the column belongs to.                                                                                                      |
| `data_table`             | Data table view.                                                                                                                       |
| `label`                  | Label that will be used when rendering the column header.                                                                              |
| `translation_parameters` | Parameters used when translating the header translatable values (e.g. label).                                                          |
| `translation_domain`     | Translation domain used when translating the column translatable values. If `false`, the translation is disabled.                      |
| `sort_parameter_name`    | Name of the parameter that holds the sorting data array (e.g. `[{sort_parameter_name}][field]`, `[{sort_parameter_name}][direction]`). |
| `sorted`                 | Determines whether the column is currently being sorted.                                                                               |
| `sort_field`             | Sort field used by the sortable behavior. If `false`, the sorting is disabled for the column.                                          |
| `sortable`               | `true` if the column can be sorted, from the [`sort`](types/column/column.md#sort) option. The header renders a sort link only when this and the data table's `sorting_enabled` are `true`. |
| `sort_direction`         | Direction in which the column is currently being sorted.                                                                               |
| `block_prefixes`         | Block prefixes, respecting the type inheritance.                                                                                       |
| `template`               | The column's [template](#column-templates), from the `template` option.                                                                |
| `export`                 | `true` if the column is exportable.                                                                                                    |
| `attr`                   | Attributes used in rendering the column header.                                                                                        |
| `filter_form`            | Form view of the column's [header filter](../docs/features/filtering.md#column-header-filters), a child of the filtration form. `null` without one. |

**Header filters render in the `column_header_filter` block**, inside the column's `<th>`.
Set these variables there to add attributes:

| Variable               | Rendered on                                                      |
|------------------------|------------------------------------------------------------------|
| `filter_attr`          | Wrapper `<div>`                                                  |
| `filter_operator_attr` | Operator select. Merged over the form field's own `attr`.        |
| `filter_value_attr`    | Value input. Merged over the form field's own `attr`.            |

```twig
{% block column_header_filter %}
    {% with {
        filter_attr: { class: 'header-filter' },
        filter_value_attr: { class: 'header-filter-input' },
    } %}
        {{ parent() }}
    {% endwith %}
{% endblock %}
```

> In `bootstrap_5` and `tabler`, a `class` in `filter_attr` replaces the default `d-flex gap-1 pb-1`.

**`column_header` renders the `<th>` and the label.** Set these variables there to add attributes:

| Variable        | Rendered on                                                                              |
|-----------------|------------------------------------------------------------------------------------------|
| `label_attr`    | Sort link `<a>`, or the label `<span>` of a column that can't be sorted                  |
| `active_attr`   | `<th>` of the sorted column. Merged over `attr`, with both classes kept.                 |
| `inactive_attr` | `<th>` of a sortable column that isn't sorted. Merged like `active_attr`.                |

> Built-in themes add their own classes to `label_attr` and `active_attr`, and keep yours.

### Column value variables

The following variables are common to every column type value:

| Variable                 | Usage                                                                                                                                            |
|--------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------|
| `name`                   | Name of the column.                                                                                                                              |
| `column`                 | Column value view.                                                                                                                               |
| `row`                    | Value row the column belongs to.                                                                                                                 |
| `data_table`             | Data table view.                                                                                                                                 |
| `data`                   | Holds the norm data of a column.                                                                                                                 |
| `value`                  | Holds the string representation of a column value.                                                                                               |
| `translatable`           | `true` if the cell prints `translation_key` instead of `value`: the value is a `TranslatableInterface`, `value_translation_domain` isn't `false`, or the column is a boolean column. |
| `is_instance_of_translatable` | `true` if `translation_key` is a `TranslatableInterface`.                                                                                   |
| `translation_key`        | Key the cell prints: the `value_translation_key` option, else the value itself when it is translatable and a string or `TranslatableInterface`; a boolean column's `label_true` or `label_false`. `null` → the cell prints `value`. It is translated unless `translation_domain` is `false`. |
| `translation_parameters` | Parameters used when translating the translatable values.                                                                                        |
| `translation_domain`     | Translation domain used when translating the column translatable values. If `false`, the translation is disabled.                                |
| `block_prefixes`         | Block prefixes, respecting the type inheritance.                                                                                                 |
| `template`               | The column's [template](#column-templates), from the `template` option.                                                                          |
| `attr`                   | Attributes used in rendering the column value.                                                                                                   |
| `cell_attr`              | Attributes used in rendering the column value cell (`<td>`). Set by the `value_cell_attr` column option.                                         |

### Filter variables

The following variables are common to every filter type:

| Variable                       | Usage                                                                                                             |
|--------------------------------|-------------------------------------------------------------------------------------------------------------------|
| `name`                         | Name of the filter.                                                                                               |
| `form_name`                    | Form field name of the filter (dots replaced with `:`).                                                           |
| `label`                        | Label of the filter.                                                                                              |
| `label_translation_parameters` | Parameters used when translating the `label` option.                                                              |
| `translation_domain`           | Translation domain of the filter's label and of its values in the filter chips. `false` disables translation.     |
| `query_path`                   | Field name used in the query (e.g. in DQL, like `product.name`)                                                   |
| `form_type`                    | FQCN of the form field type used to render the filter control.                                                    |
| `form_options`                 | Array of options passed to the form type defined in `form_type`.                                                  |
| `operator_form_type`           | FQCN of the form field type used to render the operator control.                                                  |
| `operator_form_options`        | Array of options passed to the form type defined in `operator_form_type`.                                         |
| `operator_selectable`          | `true` if the user can pick the operator.                                                                         |
| `default_operator`             | Operator used when the user picks none, an `Operator` case.                                                       |
| `supported_operators`          | List of `Operator` cases the user can pick from.                                                                  |
| `data`                         | Holds the norm data of a filter.                                                                                  |
| `value`                        | Holds the string representation of a filter value.                                                                |

### Action variables

The following variables are common to every action type:

| Variable                 | Usage                                                                                                             |
|--------------------------|-------------------------------------------------------------------------------------------------------------------|
| `name`                   | Name of the action.                                                                                               |
| `identifier`             | `[table]--[context]-action--[name]`, plus `--[row]` for row actions, e.g. `products--row-action--delete--3`. Use it for element ids. Same-named actions in one row (e.g. in two dropdowns) share it. |
| `label`                  | Label of the action.                                                                                              |
| `data_table`             | Data table view.                                                                                                  |
| `block_prefixes`         | Block prefixes, respecting the type inheritance.                                                                  |
| `translation_domain`     | Translation domain used when translating the action translatable values. If `false`, the translation is disabled. |
| `translation_parameters` | Parameters used when translating the action translatable values (e.g. label).                                     |
| `attr`                   | Attributes used in rendering the action.                                                                          |
| `icon`                   | Icon name from the `icon` option, rendered by the theme's `icon` block. `null` → no icon.                         |
| `icon_attr`              | Attributes used in rendering the action icon.                                                                     |
| `icon_only`              | From the [`icon_only`](types/action/button.md#icon-only) option. `true` only when the action also has an `icon`.  |
| `context`                | Where the action is defined: an `ActionContext` case, `Global`, `Row` or `Batch`.                                 |
| `batch`                  | `true` for batch actions. Their element gets the selected row identifiers.                                        |
| `variant`                | Style variant from the `variant` option, e.g. `primary` or `destructive`. `null` → the theme's default.           |
| `visible`                | From the `visible` option. `false` → the action renders nothing.                                                  |
| `confirmation`           | Action confirmation options. If `false`, the action is not confirmable. The button that opens the confirmation has `data-testid="kreyu-[identifier]--confirmation-trigger"`. |
| `disabled`               | From the `disabled` option. `true` → the theme renders `action_disabled_control` instead of the action.          |
| `disabled_reason`        | From the `disabled_reason` option, untranslated. `null` → no tooltip.                                            |
| `size`                   | Modal action only. From the `size` option: `null`, `sm`, `lg`, `xl` or `full`.                                    |
| `csrf_token`             | Form action only. CSRF token rendered as a hidden `_token` input. Set by the `csrf_token_id` option; `null` = none. |

### Theme variables

No type sets these. Pass them to `data_table()`, or set them with `{% with %}` in your theme:

| Variable                           | Rendered on                                                          |
|------------------------------------|----------------------------------------------------------------------|
| `root_attr`                        | Root `<div>`. Its `data-controller` is appended to the bundle's own. |
| `active_filters_attr`              | Filter chips wrapper.                                                |
| `table_body_row_group_header_attr` | Group header `<th>`. Bootstrap 5 default: `class="table-light"`.     |
| `table_attr`                       | `<table>`. Your `class` replaces the Bootstrap 5 and Tabler default. daisyUI and Tailwind add their classes to yours. |
| `table_body_row_no_results_attr`   | `<td>` of the "No results found" row.                                |
| `table_body_row_details_attr`      | `<td>` of each [details row](../docs/features/row-details.md).       |

```twig
{{ data_table(products, {
    root_attr: { class: 'products-table', 'data-controller': 'products' },
    active_filters_attr: { class: 'chips' },
}) }}
```

See [Theming](../docs/features/theming.md#adding-html-attributes) for more.

### Dialog and pagination variables

Set these with `{% with %}` in the block named below. Each is merged over the bundle's own attributes, except `confirm_button_attr`.

> The dialog variables and sub-blocks apply to `base` and themes extending it. Bootstrap 5 and Tabler render their own Bootstrap modal.

| Variable                  | Block                                               | Rendered on                                                                         |
|---------------------------|-----------------------------------------------------|-------------------------------------------------------------------------------------|
| `modal_attr`              | `action_modal_control`, `action_confirmation_modal` | `<dialog>`                                                                          |
| `modal_box_attr`          | `action_modal_control`, `action_confirmation_modal` | `<div>` around everything inside the `<dialog>`. Not rendered unless set.           |
| `modal_content_attr`      | `action_modal_control`                              | `<div>` the loaded content goes into                                                |
| `modal_close_button_attr` | `action_modal_control`                              | Close button                                                                        |
| `modal_title_attr`        | `action_confirmation_modal`                         | Title `<h2>`                                                                        |
| `modal_description_attr`  | `action_confirmation_modal`                         | Description `<p>`                                                                   |
| `cancel_button_attr`      | `action_confirmation_modal`                         | Cancel button                                                                       |
| `confirm_button_attr`     | `action_confirmation_modal`                         | Confirm button. Arrives with `href` (links) or `type: submit` (forms).              |
| `confirm_button_tag`      | `action_confirmation_modal`                         | Tag of the confirm button: `a`, or `button` for form actions.                       |
| `disabled_attr`           | `pagination_controls`                               | Disabled first, previous, next and last links, in every theme. Merged over their `attr`. Bootstrap 5, Tabler and daisyUI add your `class` to theirs; Tailwind keeps only its own. |
| `pagination_size_class`   | `pagination_controls`                               | Size class of the Bootstrap 5 `.pagination` list: `pagination-sm`. Tabler sets it empty, since its normal page links already match its small selects. |

**`confirm_button_attr` arrives filled.** Setting it outright drops `href` or `type` and the confirm button does nothing. Merge onto it:

```twig
{% block action_confirmation_modal %}
    {% with { confirm_button_attr: confirm_button_attr|merge({ class: 'btn btn-danger' }) } %}
        {{ parent() }}
    {% endwith %}
{% endblock %}
```

**A disabled action renders `action_disabled_control`**: a `<button type="button">` with the action's classes and no link, form or dialog. Every action type uses it. It keeps `attr`, minus the attributes that would open or submit something. What each theme adds:

| Theme | Disabled look | Reason |
|-------|---------------|--------|
| `base` | `aria-disabled="true"` | `title` |
| `bootstrap_5`, `tabler` | `disabled` | `title` on a focusable `<span>` with `data-bs-toggle="tooltip"`, as the Bootstrap docs show for disabled buttons. Tabler's script turns it into a tooltip; with Bootstrap, start its tooltips yourself |
| `daisyui` | `aria-disabled="true"`, styled by daisyUI's `btn` | daisyUI `tooltip tooltip-left` with a `tooltip-content` element, linked by `aria-describedby` |
| `tailwind` | `aria-disabled="true"`, `opacity-50` | Tooltip to the left, placed with CSS anchor positioning in `position: fixed`, linked by `aria-describedby` |

The button stays focusable in `base`, daisyUI and Tailwind, so keyboard users get the reason too. Bootstrap focuses the `<span>` instead.

Restyle the parts of `action_modal_control` that aren't attributes by overriding its sub-blocks: `action_modal_loading` (shown until the content loads) and `action_modal_close_button`.
`action_confirmation_modal` has the sub-blocks `action_confirmation_modal_header`, `action_confirmation_modal_body` and `action_confirmation_modal_footer`. The footer holds `action_confirmation_modal_cancel_button` and `action_confirmation_modal_confirm_button`.

::: tip
Behind the scenes, these variables are made available to the `DataTableView`, `ColumnView` and `FilterView` objects of your data table
when the DataTable component calls `buildView()`. To see what "view" variables a particular type has,
find the source code for the used type class and look for the `buildView()` method.
:::
