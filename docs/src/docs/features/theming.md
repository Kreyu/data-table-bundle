# Theming

Every piece of HTML this bundle renders comes from a [Twig](https://twig.symfony.com/) theme or a column template.
Pick a shipped theme, then override only what you need.

[[toc]]

## Selecting a theme

Set one theme and one icon set for every table:

::: code-group
```yaml [YAML]
# config/packages/kreyu_data_table.yaml
kreyu_data_table:
  defaults:
    theme: bootstrap_5   # base (default), bootstrap_5, tabler, daisyui, tailwind or your theme's name
    icons: ux            # none (default), ux or webfont
    themes:
      - 'data_table/theme/_group_totals.html.twig'
```

```php [PHP]
// config/packages/kreyu_data_table.php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'theme' => 'bootstrap_5', // base (default), bootstrap_5, tabler, daisyui, tailwind or your theme's name
            'icons' => 'ux',          // none (default), ux or webfont
            'themes' => [
                'data_table/theme/_group_totals.html.twig',
            ],
        ],
    ]);
};
```
:::

This gives the same theme list as writing it by hand:

```yaml
kreyu_data_table:
  defaults:
    themes:
      - '@KreyuDataTable/theme/bootstrap_5.html.twig'
      - '@KreyuDataTable/theme/bootstrap_icons_ux.html.twig'
      - 'data_table/theme/_group_totals.html.twig'
```

- Your own `themes` come after the theme and its icon theme, and override them.
- If you list a theme twice, it's used once.
- `theme` defaults to `base`. With no config, tables use `@KreyuDataTable/theme/base.html.twig` and `@KreyuDataTable/theme/icons_none.html.twig`.
- Every table renders with the base theme. If a table's theme list leaves out `@KreyuDataTable/theme/base.html.twig`, the bundle puts it first. That covers this config, the [`themes` option](#per-table-themes), the builder's `setThemes()` and `addTheme()`, the `themes` variable of `data_table()` and the `data_table_theme` tag. The table's forms get the base theme too.

| `theme`        | Theme file                                    | Styles for                                                              |
|----------------|-----------------------------------------------|-------------------------------------------------------------------------|
| `base`         | `@KreyuDataTable/theme/base.html.twig`        | Plain HTML, no CSS framework                                            |
| `bootstrap_5`  | `@KreyuDataTable/theme/bootstrap_5.html.twig` | [Bootstrap 5](https://getbootstrap.com/docs/5.0/)                       |
| `tabler`       | `@KreyuDataTable/theme/tabler.html.twig`      | [Tabler UI Kit](https://tabler.io/), built on `bootstrap_5`             |
| `daisyui`      | `@KreyuDataTable/theme/daisyui.html.twig`     | [daisyUI 5](https://daisyui.com/) on Tailwind CSS 4, see [daisyUI theme](#daisyui-theme) |
| `tailwind`     | `@KreyuDataTable/theme/tailwind.html.twig`    | [Tailwind CSS 4](https://tailwindcss.com/), see [Tailwind theme](#tailwind-theme) |
| any other name | `data_table/theme/<name>.html.twig`           | Your theme, see [Your own theme](#your-own-theme)                       |

`base` renders every feature as plain HTML, with no CSS. That covers global and batch actions, row dropdowns, filters, export, personalization and column groups.
Dialogs, the filters dialog included, are native `<dialog>` elements, and dropdowns are `<details>` elements.
The other themes extend it, so it's also the place to start a theme for another CSS framework.

The [Twig reference](../../reference/twig.md#action-bar-blocks) lists the blocks above the table.

::: warning Theme order matters
Each theme overrides the themes before it. Put the most specific theme last. See [Theme order](#theme-order).
:::

## Where your templates go

Your themes and column templates go in `templates/data_table/`, laid out like the bundle's own templates:

| Template                         | Yours                                             | Bundle's                                     |
|----------------------------------|---------------------------------------------------|----------------------------------------------|
| Theme                            | `templates/data_table/theme/<name>.html.twig`     | `@KreyuDataTable/theme/<name>.html.twig`     |
| Column template                  | `templates/data_table/column/<file>`              | `@KreyuDataTable/column/<file>`              |
| Copy of a column template for one theme | `templates/data_table/theme/<name>/column/<file>` | `@KreyuDataTable/theme/<name>/column/<file>` |

Twig names leave out `templates/`, so a weight column's `template` is `data_table/column/weight.html.twig`.

`data_table` comes from the [`template_directory`](../../reference/configuration.md#template-directory) setting, relative to Twig's default path (usually `templates/`). The examples on this page use the default.

## Your own theme

**Put your theme in `templates/data_table/theme/<name>.html.twig` and set its name as `theme`:**

::: code-group
```yaml [YAML]
# config/packages/kreyu_data_table.yaml
kreyu_data_table:
  defaults:
    theme: acme
    icons: ux
```

```php [PHP]
// config/packages/kreyu_data_table.php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'theme' => 'acme',
            'icons' => 'ux',
        ],
    ]);
};
```
:::

```twig
{# templates/data_table/theme/acme.html.twig #}
{% extends '@KreyuDataTable/theme/bootstrap_5.html.twig' %}

{% block column_header_label %}
    <span class="text-uppercase">{{ parent() }}</span>
{% endblock %}
```

If the file is missing, the container build fails:

```
Data table theme "acme" was not found. Create "templates/data_table/theme/acme.html.twig", or use one of the built-in themes: "base", "bootstrap_5", "tabler", "daisyui", "tailwind".
```

Your theme needs `{% extends %}` only to call `parent()`. Every table starts with the base theme, so a theme without `extends` defines only the blocks it changes, and they replace the shipped ones everywhere they render:

```twig
{# templates/data_table/theme/acme.html.twig #}
{% block sort_arrow_none %}
    <span class="text-muted">↕</span>
{% endblock %}
```

Extend `bootstrap_5` or `tabler` to build on them. For another CSS framework, extend `base` or skip `extends`.

::: tip Icons for your theme
Your theme gets the generic icon theme, `icons_ux.html.twig` or `icons_webfont.html.twig`. If it extends `bootstrap_5` or `tabler` and should render their icons, leave `icons` out and list their icon theme in `themes`:

```yaml
kreyu_data_table:
  defaults:
    theme: acme
    themes:
      - '@KreyuDataTable/theme/bootstrap_icons_ux.html.twig'
```
:::

Themes that only add a few blocks go in `themes`, after the main theme. Start their name with `_`: the bundle looks for no [column template copies](#column-templates) under them.

```twig
{# templates/data_table/theme/_group_totals.html.twig #}
{% block table_body_row_group_footer %}
    <tr><th colspan="{{ column_count }}">{{ value_row.vars.group_rows|length }} products</th></tr>
{% endblock %}
```

Column headers are theme blocks: `column_header`, `column_header_label`, `column_header_filter` and the sort arrows `sort_arrow_none`, `sort_arrow_asc` and `sort_arrow_desc`.
Column values aren't. They come from [column templates](#column-templates).
See the [Twig reference](../../reference/twig.md#column-templates) for themed column templates and the `icon` block.

## Icon themes

`icons` adds the icon theme that matches your `theme`:

| `theme`                    | `icons: ux`                                          | `icons: webfont`                                          |
|----------------------------|------------------------------------------------------|-----------------------------------------------------------|
| `bootstrap_5`              | `@KreyuDataTable/theme/bootstrap_icons_ux.html.twig` | `@KreyuDataTable/theme/bootstrap_icons_webfont.html.twig` |
| `tabler`                   | `@KreyuDataTable/theme/tabler_icons_ux.html.twig`    | `@KreyuDataTable/theme/tabler_icons_webfont.html.twig`    |
| any other, yours included  | `@KreyuDataTable/theme/icons_ux.html.twig`           | `@KreyuDataTable/theme/icons_webfont.html.twig`           |

`icons: none` adds `@KreyuDataTable/theme/icons_none.html.twig`, which renders no icons.
If you write out the theme list yourself, add one of these icon themes. Without one, tables that show an icon throw, because no theme has the `icon` block.

Bootstrap themes use [Bootstrap Icons](https://icons.getbootstrap.com/), Tabler themes use [Tabler Icons](https://tabler.io/icons).
You can also list any of these files in `themes` yourself, for example to pair Tabler with Bootstrap Icons.

`ux` renders icons through [Symfony UX Icons](https://symfony.com/bundles/ux-icons). **Install `symfony/ux-icons` and import each icon you use:**

```shell
symfony console ux:icons:import bi:check
```

The generic `icons_ux.html.twig` also renders icons stored in your project:

- `user-profile` renders `assets/icons/user-profile.svg`
- `admin:user-profile` renders `assets/icons/admin/user-profile.svg`

See the [Symfony UX Icons documentation](https://symfony.com/bundles/ux-icons/current/index.html#loading-icons) for how icons are loaded.

`webfont` renders icons as `<i>` elements with CSS classes. **Add the icon font's CSS to your page.**
Bootstrap's `check` icon renders as `<i class="bi bi-check"></i>`.
The generic `icons_webfont.html.twig` takes full class names, so write `bi bi-check` instead of `check`.

## daisyUI theme

The theme is built for daisyUI 5 and Tailwind CSS 4. Modals, confirmations, filters, export and personalization open in native `<dialog>` elements.

1. `config/packages/kreyu_data_table.yaml`, with the generic icon theme and Symfony's daisyUI form theme:

   ```yaml
   kreyu_data_table:
     defaults:
       theme: daisyui
       icons: ux
       form_themes:
         - 'daisyui_5_layout.html.twig'
   ```

   The theme styles the inputs, selects and checkboxes of filters and the export form itself. The [form theme](#your-form-themes) adds the rest, such as error messages and expanded choices. It applies only inside the tables' forms.

   > `daisyui_5_layout.html.twig` ships with Symfony 8.1+. On Symfony 6, 7 and 8.0, drop `form_themes`: error messages and expanded choices stay unstyled until you add your own form theme.

   > If some tables use another theme, set the [`form_themes`](../../reference/types/data-table.md#form-themes) option on the daisyUI tables instead of the default. Don't add the form theme to `twig.form_themes`: it restyles the forms of your other tables too.

2. Your Tailwind entry CSS. Tailwind doesn't scan `vendor/`, so point it at the theme, its SVG icons, its column templates and Symfony's daisyUI form theme:

   ```css
   @import "tailwindcss";
   @plugin "daisyui";

   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/theme/daisyui.html.twig";
   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/theme/_svg_icons.html.twig";
   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/theme/daisyui";
   @source "../../vendor/symfony/twig-bridge/Resources/views/Form/daisyui_5_layout.html.twig";
   ```

   The paths are relative to the CSS file. Adjust them if yours isn't in `assets/styles/`. On Symfony 6, 7 and 8.0, drop the last `@source` line.

3. `assets/controllers.json`: keep the `dialog` controller enabled. Modal actions, confirmations, filters, export and personalization use it.

> Dropdown actions open as a [popover](https://daisyui.com/components/dropdown/) placed with CSS anchor positioning, so the scrolling table doesn't clip them.

## Tailwind theme

The theme is built for plain Tailwind CSS 4. The page needs Tailwind and nothing else: no plugin, no component library, no extra CSS. The theme styles filter and export fields itself, so it needs no form theme. Modals, confirmations, filters, export and personalization open in native `<dialog>` elements.

1. `config/packages/kreyu_data_table.yaml`, with the generic icon theme:

   ```yaml
   kreyu_data_table:
     defaults:
       theme: tailwind
       icons: ux
   ```

2. Your Tailwind entry CSS. Tailwind doesn't scan `vendor/`, so point it at the theme, its SVG icons and its column templates:

   ```css
   @import "tailwindcss";

   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/theme/tailwind.html.twig";
   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/theme/_svg_icons.html.twig";
   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/theme/tailwind";
   ```

   The paths are relative to the CSS file. Adjust them if yours isn't in `assets/styles/`.

3. `assets/controllers.json`: keep the `dialog` controller enabled. Modal actions, confirmations, filters, export and personalization use it.

Dark mode uses Tailwind's `dark:` variant. By default it follows the system setting. To switch it with a `dark` class on `<html>` instead, add this to your entry CSS:

```css
@custom-variant dark (&:where(.dark, .dark *));
```

> Dropdown actions open as a popover placed with CSS anchor positioning, so the scrolling table doesn't clip them.

## Tables inside `prose`

Nothing to do. The daisyUI and Tailwind themes put `not-prose` on the table's root element, so [Tailwind Typography](https://github.com/tailwindlabs/tailwindcss-typography) leaves it alone inside a `prose` element. daisyUI also sets the table's text color and line height, so it doesn't take the article's.

Bootstrap has no `prose` class. Tabler's `.prose` and `.markdown` don't restyle tables nested in other elements, but the table inherits their larger font size (16 px instead of 14 px).

## Popovers and tooltips

The bundle's own popups stay whole in every theme: dropdown menus, the tooltip of a [disabled action](../../reference/types/action/action.md#disabled-reason) and modals. Native select lists and date pickers open over the filters dialog.

**The table itself scrolls sideways when it's wider than its box**, in every theme but base. CSS can't scroll one direction and let content overflow in the other, so the scrolling box also cuts off anything that sticks out above or below the table:

- the date picker of a [header filter](filtering.md) in a table with few rows
- a CSS tooltip in the last row, such as daisyUI's `tooltip tooltip-bottom`

Bootstrap documents the same limit for `.table-responsive`.

**Open such popups in the browser's top layer, or with `position: fixed`**: the [Popover API](https://developer.mozilla.org/en-US/docs/Web/API/Popover_API) (`popover` attribute), a `<dialog>`, a Bootstrap tooltip, or your widget's option that attaches the popup to `<body>`. These aren't cut off.

A CSS tooltip that opens upward (`tooltip-top`, daisyUI's default) stays whole while it's shorter than the rows and header above it.

## Your form themes

The table's forms render with the table's themes as their form themes: filters dialog, header filters, search, export and personalization. A form block in any of your themes applies there, such as `kreyu_data_table_filter_data_row` in a theme that extends `bootstrap_5`. Form themes from `twig.form_themes` lose to them there.

**List the form themes that must win in `form_themes`.** They're applied after the data table themes:

::: code-group
```yaml [YAML]
# config/packages/kreyu_data_table.yaml
kreyu_data_table:
  defaults:
    form_themes:
      - 'form/date_range_theme.html.twig'
```

```php [PHP]
<?php // config/packages/kreyu_data_table.php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'form_themes' => ['form/date_range_theme.html.twig'],
        ],
    ]);
};
```
:::

For example, to render date range filters with your own component:

```twig
{# templates/form/date_range_theme.html.twig #}
{% block kreyu_data_table_date_range_widget %}
    {{ component('DateRangePicker', { from: form.from, to: form.to }) }}
{% endblock %}
```

For one table, set the [`form_themes`](../../reference/types/data-table.md#form-themes) option instead.

## Per-table themes

The `defaults` key sets every table's default `themes` option. Override it in a data table type:

```php
namespace App\DataTable\Type;

use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('themes', [
            '@KreyuDataTable/theme/bootstrap_5.html.twig',
            '@KreyuDataTable/theme/bootstrap_icons_ux.html.twig',
            'data_table/theme/_group_totals.html.twig',
        ]);
    }
}
```

Or for one table, when you create it:

```php
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;

    public function index(Request $request)
    {
        $dataTable = $this->createDataTable(
            type: ProductDataTableType::class,
            query: $query,
            options: [
                'themes' => [
                    '@KreyuDataTable/theme/bootstrap_5.html.twig',
                    '@KreyuDataTable/theme/bootstrap_icons_ux.html.twig',
                    'data_table/theme/_group_totals.html.twig',
                ],
            ],
        );
    }
}
```

`themes` replaces the configured list, so list the shipped theme too. The base theme is added in front when it's missing.

Or in the Twig template that renders the table, with the `data_table_theme` tag. It adds themes after the table's own:

```twig
{% data_table_theme products 'data_table/theme/_group_totals.html.twig' %}

{{ data_table(products) }}
```

Pass several themes with `with`:

```twig
{% data_table_theme products with [
    '@KreyuDataTable/theme/bootstrap_5.html.twig',
    '@KreyuDataTable/theme/bootstrap_icons_ux.html.twig',
    'data_table/theme/_group_totals.html.twig',
] %}

{{ data_table(products) }}
```

Add `only` to drop the configured themes and use only the given ones. The base theme stays, unlike `only` in Symfony's form themes:

```twig
{% data_table_theme products with ['data_table/theme/acme.html.twig'] only %}

{{ data_table(products) }}
```

Each table's own themes decide everything it renders, its [column templates](#column-templates) included.

For a one-off tweak on a single page, use the page itself as a theme with `_self`:

```twig
{% data_table_theme products _self %}

{% block content %}
    {{ data_table(products) }}
{% endblock %}

{% block sort_arrow_none %}
    <span class="text-muted">↕</span>
{% endblock %}
```

To change how one column's values look, set its [`template` option](#extending-a-column) instead.

## Adding HTML attributes

**Pass attributes for built-in elements as variables**, no block override needed:

```twig
{{ data_table(products, {
    root_attr: { class: 'products-table', 'data-controller': 'products' },
    active_filters_attr: { class: 'chips' },
}) }}
```

| Variable              | Rendered on                                                          |
|-----------------------|----------------------------------------------------------------------|
| `root_attr`           | Root `<div>`. Its `data-controller` is appended to the bundle's own. |
| `active_filters_attr` | Filter chips wrapper.                                                |

Column header label → set `label_attr` in the `column_header` block. It lands on the sort link (`<a>`), or on a `<span>` when the column isn't sortable:

```twig
{% block column_header %}
    {% with { label_attr: { class: 'text-nowrap' } } %}
        {{ parent() }}
    {% endwith %}
{% endblock %}
```

> In `bootstrap_5` and `tabler`, your `label_attr` and `active_attr` classes are added to the theme's own. `active_filters_attr` works in every theme, but a `class` there replaces Bootstrap's default `d-flex flex-wrap align-items-center gap-1`.

Dialogs and disabled pagination links → set the [dialog and pagination variables](../../reference/twig.md#dialog-and-pagination-variables) in the block that renders them. `disabled_attr` works in every theme. Restyle the `base` dialogs without copying their markup:

```twig
{% block action_confirmation_modal %}
    {% with {
        modal_attr: { class: 'modal' },
        modal_box_attr: { class: 'modal-box' },
        cancel_button_attr: { class: 'btn' },
        confirm_button_attr: confirm_button_attr|merge({ class: 'btn btn-error' }),
    } %}
        {{ parent() }}
    {% endwith %}
{% endblock %}
```

> `bootstrap_5` and `tabler` render Bootstrap modals. Of the dialog variables, only `confirm_button_attr` and `confirm_button_tag` apply there.

## Rendering HTML attributes

The `attributes` macro in `@KreyuDataTable/theme/base.html.twig` renders HTML attributes from an array:

```twig
{% from '@KreyuDataTable/theme/base.html.twig' import attributes %}

<span{{ attributes({ id: 'foo', class: 'text-center' }) }}></span>

{# Rendered as: #}
<span id="foo" class="text-center"></span>
```

Empty arrays render an empty string:

```twig
<span{{ attributes([]) }}></span>

{# Rendered as: #}
<span></span>
```

The output starts with a space when at least one attribute is passed. Don't add one yourself, or you get two:

```twig
{% from '@KreyuDataTable/theme/base.html.twig' import attributes %}

<span {{ attributes({ id: 'foo', class: 'text-center' }) }}></span>

{# Rendered as: #}
<span  id="foo" class="text-center"></span>
```

Attributes set to `false` aren't rendered:

```twig
{% from '@KreyuDataTable/theme/base.html.twig' import attributes %}

<span{{ attributes({ foo: false }) }}></span>

{# Rendered as: #}
<span></span>
```

Attributes set to `true` or an empty string render without a value:

```twig
{% from '@KreyuDataTable/theme/base.html.twig' import attributes %}

<input{{ attributes({ disabled: true, readonly: '' }) }}></input>

{# Rendered as: #}
<input disabled readonly></input>
```

`class` and `id` are the exceptions: set to an empty string, they aren't rendered at all:

```twig
{% from '@KreyuDataTable/theme/base.html.twig' import attributes %}

<span{{ attributes({ id: '', class: '' }) }}></span>

{# Rendered as: #}
<span></span>
```

To merge a class with defaults, use the Twig `merge` filter:

```twig
{% set attr = { class: 'btn-sm' } %}

{% set attr = attr|merge({ class: 'btn btn-primary ' ~ attr.class }) %}

{# Now "attr" equals to: { class: 'btn btn-primary btn-sm' } #}
```

To append the class instead:

```twig
{% set attr = { class: 'btn' } %}

{% set attr = attr|merge({ class: (attr.class|default(''))|trim ~ ' btn-primary' }) %}

{# Now "attr" equals to: { class: 'btn btn-primary' } #}
```

When `attr` may have no `class`, use the `default` and `trim` filters to avoid stray spaces:

```twig
{% set attr = {} %}

{% set attr = attr|merge({ class: ('btn btn-primary ' ~ attr.class|default(''))|trim }) %}

{# Now "attr" equals to: { class: 'btn btn-primary' } #}
```

## Theme order

**Each block renders from the last theme that defines it**, also when another theme's block renders it with `block()`. It works like Symfony's form themes.
Take a table with two themes:

```twig
{# templates/data_table/theme/theme_a.html.twig #}

{% block column_header %}
    {{ block('column_label') }}
{% endblock %}

{% block column_label %}
    Label A
{% endblock %}
```

```twig
{# templates/data_table/theme/theme_b.html.twig #}

{% block column_label %}
    Label B
{% endblock %}
```

With `themes: ['data_table/theme/theme_a.html.twig', 'data_table/theme/theme_b.html.twig']`, `column_header` renders "Label B". Theme B needs no `extends`.

- `parent()` still goes up the `extends` chain of the template that defines the block.
- `block('column_label', 'data_table/theme/theme_a.html.twig')`, with a template name, renders only from that template and the templates it extends.

Templates outside the table's themes, such as column templates and your pages, render theme blocks with `data_table_theme_block()`:

```twig
{# templates/data_table/column/weight.html.twig #}
{% extends '@KreyuDataTable/column/number.html.twig' %}

{% block header %}
    {{ data_table_theme_block(data_table, 'column_header') }}
{% endblock %}
```

`data_table_theme_block()` passes the current context on, so `attr` can render twice:

```twig
{% block column_header %}
    {% from '@KreyuDataTable/theme/base.html.twig' import attributes %}
    {% set attr = { class: 'text-center' } %}

    <span{{ attributes(attr) }}>
        {{ data_table_theme_block(data_table, 'column_label') }}
    </span>
{% endblock %}

{% block column_label %}
    {% from '@KreyuDataTable/theme/base.html.twig' import attributes %}

    {# When rendered from "column_header", the variable "attr" equals { class: 'text-center' } #}
    <span{{ attributes(attr) }}>
        Label
    </span>
{% endblock %}
```

```html
<span class="text-center">
    <span class="text-center">
        Label
    </span>
</span>
```

Pass `resetAttr = true` to render the block with an empty `attr`:

```twig
{% block column_header %}
    {% from '@KreyuDataTable/theme/base.html.twig' import attributes %}
    {% set attr = { class: 'text-center' } %}

    <span{{ attributes(attr) }}>
        {{ data_table_theme_block(data_table, 'column_label', resetAttr = true) }}
    </span>
{% endblock %}

{% block column_label %}
    {% from '@KreyuDataTable/theme/base.html.twig' import attributes %}

    {# When rendered from "column_header", the variable "attr" now equals [] #}
    <span{{ attributes(attr) }}>
        Label
    </span>
{% endblock %}
```

```html
<span class="text-center">
    <span>
        Label
    </span>
</span>
```

## Column templates

Each column type renders from its own Twig template, set by its `template` option.
The template's `value` block renders the cell content and its `header` block renders the `<th>`.

Built-in templates live in `@KreyuDataTable/column/` and extend each other the way the types do through `getParent()`:

| Column type            | Template                    | Extends                | Themed copies                         |
|------------------------|-----------------------------|------------------------|---------------------------------------|
| `ColumnType`           | `column.html.twig`          |                        |                                       |
| `TextColumnType`       | `text.html.twig`            | `column.html.twig`     |                                       |
| `NumberColumnType`     | `number.html.twig`          | `column.html.twig`     | `bootstrap_5`, `daisyui`, `tailwind`  |
| `MoneyColumnType`      | `money.html.twig`           | `number.html.twig`     | `bootstrap_5`, `daisyui`, `tailwind`  |
| `BooleanColumnType`    | `boolean.html.twig`         | `column.html.twig`     | `tabler`                              |
| `DateColumnType`       | `date.html.twig`            | `column.html.twig`     |                                       |
| `DateTimeColumnType`   | `date_time.html.twig`       | `column.html.twig`     |                                       |
| `DatePeriodColumnType` | `date_period.html.twig`     | `column.html.twig`     |                                       |
| `EnumColumnType`       | `enum.html.twig`            | `column.html.twig`     |                                       |
| `HtmlColumnType`       | `html.html.twig`            | `column.html.twig`     |                                       |
| `LinkColumnType`       | `link.html.twig`            | `column.html.twig`     |                                       |
| `IconColumnType`       | `icon.html.twig`            | `column.html.twig`     | `bootstrap_5`, `daisyui`, `tailwind`  |
| `CollectionColumnType` | `collection.html.twig`      | `column.html.twig`     |                                       |
| `TemplateColumnType`   | `template.html.twig`        | `column.html.twig`     |                                       |
| `CheckboxColumnType`   | `checkbox.html.twig`        | `column.html.twig`     | `bootstrap_5`, `tabler`, `daisyui`, `tailwind` |
| `ActionsColumnType`    | `actions.html.twig`         | `column.html.twig`     | `bootstrap_5`, `daisyui`, `tailwind`  |

- `column.html.twig` renders the value in a `<span>`, translated when the column is translatable. Its `header` block renders the theme's `column_header` block, so header markup, label and header filter stay in the theme.
- `checkbox.html.twig` overrides `header` with the select-all checkbox.
- Themed copies live in `@KreyuDataTable/theme/<theme>/column/` and replace the plain template for tables that use that theme. `tabler` extends `bootstrap_5`, so it also uses the Bootstrap copies, except for `checkbox` and `boolean`, where it has its own.

If your custom column type sets no `template`, it renders with its parent type's template.
The [Twig reference](../../reference/twig.md#column-value-variables) lists the variables a `value` block can use.

**Set `template` to a full path inside `data_table/column/` or `@KreyuDataTable/column/`.** Subdirectories work: `data_table/column/admin/weight.html.twig`. Other paths, and paths with a `..` segment, fail when the column is built:

```
Resolving options of column "weight" of type "Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType" failed: Template "column/weight.html.twig" is outside the column template directories "data_table/column/" and "@KreyuDataTable/column/". Move it to "data_table/column/weight.html.twig".
```

The table's themes then pick the file the column renders. The bundle walks them from the last to the first, and each theme's `extends` chain from the theme itself up: a `tabler` table checks `tabler`, then `bootstrap_5`, then `base`. Built-in templates and yours are looked up differently.

A built-in template, `@KreyuDataTable/column/number.html.twig`, on a `tabler` table:

| # | Tried                                                     |
|---|-----------------------------------------------------------|
| 1 | `data_table/theme/tabler/column/number.html.twig`         |
| 2 | `@KreyuDataTable/theme/tabler/column/number.html.twig`    |
| 3 | `data_table/theme/bootstrap_5/column/number.html.twig`    |
| 4 | `@KreyuDataTable/theme/bootstrap_5/column/number.html.twig` |
| 5 | `data_table/theme/base/column/number.html.twig`           |
| 6 | `@KreyuDataTable/theme/base/column/number.html.twig`      |
| 7 | `@KreyuDataTable/column/number.html.twig`                 |

Your template, `data_table/column/weight.html.twig`, on a `tabler` table:

| # | Tried                                                     |
|---|-----------------------------------------------------------|
| 1 | `data_table/theme/tabler/column/weight.html.twig`         |
| 2 | `data_table/theme/bootstrap_5/column/weight.html.twig`    |
| 3 | `data_table/theme/base/column/weight.html.twig`           |
| 4 | `data_table/column/weight.html.twig`                      |

The column renders the first file that exists. Bundle copies replace only built-in templates, never yours.

Only themes named `data_table/theme/<name>.html.twig` or `@KreyuDataTable/theme/<name>.html.twig` have copies. The lookup skips names starting with `_`, the bundle's icon themes and other templates in the list, such as a page used as a theme with `_self`.

If no file exists, rendering fails with a `Twig\Error\LoaderError` that lists the paths it tried, here on a `bootstrap_5` table:

```
Template "data_table/column/weight.html.twig" of column "weight" was not found. Looked in: "data_table/theme/bootstrap_5/column/weight.html.twig", "data_table/theme/base/column/weight.html.twig", "data_table/column/weight.html.twig".
```

The profiler shows the same list for each column, see [Profiler warnings](#profiler-warnings).

## Extending a column

Say a weight column should show a box icon in front of the number.

1. `templates/data_table/column/weight.html.twig`: extend the number template and wrap <code v-pre>{{ parent() }}</code>:

   ```twig
   {% extends '@KreyuDataTable/column/number.html.twig' %}

   {% block value %}
       {% with { icon: 'box', icon_attr: {} } %}
           {{ data_table_theme_block(data_table, 'icon') }}
       {% endwith %}

       {{ parent() }}
   {% endblock %}
   ```

   <code v-pre>{{ parent() }}</code> renders the formatted number. The table's [icon theme](#icon-themes) provides the `icon` block.

2. Use it for one column with the `template` option:

   ```php
   use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;

   $builder->addColumn('weight', NumberColumnType::class, [
       'template' => 'data_table/column/weight.html.twig',
   ]);
   ```

3. Or make it a column type, so every weight column gets it. Set the `template` default and keep `NumberColumnType` as the parent:

   ```php
   // src/DataTable/Column/Type/WeightColumnType.php
   namespace App\DataTable\Column\Type;

   use Kreyu\Bundle\DataTableBundle\Column\Type\AbstractColumnType;
   use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
   use Symfony\Component\OptionsResolver\OptionsResolver;

   class WeightColumnType extends AbstractColumnType
   {
       public function configureOptions(OptionsResolver $resolver): void
       {
           $resolver->setDefault('template', 'data_table/column/weight.html.twig');
       }

       public function getParent(): string
       {
           return NumberColumnType::class;
       }
   }
   ```

   ```php
   $builder->addColumn('weight', WeightColumnType::class);
   ```

With `theme: bootstrap_5` and `icons: webfont`, a weight of `12.5` renders as:

```html
<i class="bi bi-box"></i> <div class="text-end"><span>12.5</span></div>
```

The number is right-aligned like in every number column under Bootstrap: on `bootstrap_5` tables, `weight.html.twig` extends Bootstrap's copy of the number template. See [Theming a custom column](#theming-a-custom-column).

To change the header, override the `header` block the same way and call <code v-pre>{{ parent() }}</code> to keep the theme's `column_header` markup.

To add something inside the header cell, next to the label, define a `label` block. It replaces the label and keeps the cell, the sort link and the header filter:

```twig
{% block label %}
    <span>{{ label|trans(translation_parameters, translation_domain) }}</span>
    {{ include('data_table/_weight_legend.html.twig') }}
{% endblock %}
```

## Theming a custom column

In your templates, `{% extends '@KreyuDataTable/column/number.html.twig' %}` renders the table theme's copy of `number`, found with the [built-in lookup](#column-templates). `{% embed %}` of the same path works the same way.
So `weight.html.twig` builds on Bootstrap's right-aligned number on `bootstrap_5` tables and on the plain number on `base` tables. One template works on every theme.

> Only `extends` and `embed` resolve the plain path. `block('value', '@KreyuDataTable/column/number.html.twig')`, `include` and `use` render the named template on every theme. So does extending a theme's copy by name, like `@KreyuDataTable/theme/bootstrap_5/column/number.html.twig`.

> The lookup needs `data_table` in the context. <code v-pre>{% with { ... } only %}{{ parent() }}{% endwith %}</code> drops it, so that `parent()` renders the plain template.

Bootstrap's number copy wraps the number in a `<div>`, so the icon sits above it. **Give your template a copy for one theme to change it there only:**

```twig
{# templates/data_table/theme/bootstrap_5/column/weight.html.twig #}
{% extends 'data_table/column/weight.html.twig' %}

{% block value %}
    <div class="d-flex justify-content-end gap-1">{{ parent() }}</div>
{% endblock %}
```

Tables on `bootstrap_5` and on themes that extend it, like `tabler`, render the weight column through the copy. Other tables render `weight.html.twig` as is.

## Changing a built-in column template

Pick the file by how far the change should reach:

| Change `number` on | Create                                                             |
|--------------------|--------------------------------------------------------------------|
| Every theme        | `templates/bundles/KreyuDataTableBundle/column/number.html.twig`   |
| One theme          | `templates/data_table/theme/bootstrap_5/column/number.html.twig`   |

On every theme, use Symfony's [bundle template override](https://symfony.com/doc/current/bundles/override.html#templates). It replaces the bundle's file, and `@!KreyuDataTable` still reaches the original:

```twig
{# templates/bundles/KreyuDataTableBundle/column/number.html.twig #}
{% extends '@!KreyuDataTable/column/number.html.twig' %}

{% block value %}
    <strong>{{ parent() }}</strong>
{% endblock %}
```

Every theme's copy of `number` extends `@KreyuDataTable/column/number.html.twig`, so it builds on your file. So does `money`, which extends `number`.

To render the original in one column, set its `template` to `@!KreyuDataTable/column/number.html.twig`. That column skips your override and every theme's copy.

On one theme, add a copy for that theme and extend the plain path:

```twig
{# templates/data_table/theme/bootstrap_5/column/number.html.twig #}
{% extends '@KreyuDataTable/column/number.html.twig' %}

{% block value %}
    <div class="fw-bold">{{ parent() }}</div>
{% endblock %}
```

<code v-pre>{{ parent() }}</code> renders Bootstrap's own copy. The plain path resolves to the next file in the lookup after your copy, so copies chain instead of looping.

- Your copy applies to `bootstrap_5` tables and to themes that extend `bootstrap_5` without a copy of their own.
- `tabler` has its own `checkbox` and `boolean` copies, so your `bootstrap_5` copies of those two don't reach `tabler` tables. Add them under `data_table/theme/tabler/column/` too.
- Bundle templates extend each other by name. The bundle's `money` extends the plain `number`, so your `number` copy doesn't change money columns. Add a `money` copy too, or use the bundle override.

## Another template layout

To move your templates, set [`template_directory`](../../reference/configuration.md#template-directory). For a different layout, implement `ColumnTemplateResolverInterface` and register your class under the `kreyu_data_table.twig.column_template_resolver` id. The profiler still wraps it in debug mode.

| Method                    | Returns                                                                                                                                  |
|---------------------------|------------------------------------------------------------------------------------------------------------------------------------------|
| `resolve()`               | Template the column renders                                                                                                              |
| `getColumnTemplateName()` | Name of a `template` path inside your column directories, like `admin/weight.html.twig`; throw `\InvalidArgumentException` to reject the path when the column is built |
| `getCandidates()`         | Templates tried for a `template` path, in order; the profiler's _Looked in_ list shows them                                              |
| `resolveParent()`         | Template that `{% extends '@KreyuDataTable/column/X.html.twig' %}` renders in one of your templates                                      |

The built-in resolver rejects column templates from other bundles, like `@AcmeBundle/column/price.html.twig`. To use them, accept their paths in your resolver's `getColumnTemplateName()`.

## Profiler warnings

In debug mode, each column's _Overview_ tab in the _Data Tables_ panel shows _Template_, the file the column renders, and _Looked in_, the [lookup](#column-templates) it took.

The profiler warns when a column template extends another theme's copy by name. Take `weight.html.twig` from [Extending a column](#extending-a-column), changed to extend Bootstrap's copy. On a daisyUI table, it still renders Bootstrap's copy and skips daisyUI's.

The _Data Tables_ toolbar item then turns yellow. It shows a warning icon with the number of warnings next to the number of data tables.
The _Data Tables_ panel lists each warning in a _Theme warnings_ table: the data table, the column, the warning and its fix:

```
Column "weight" renders "data_table/column/weight.html.twig", which extends "@KreyuDataTable/theme/bootstrap_5/column/number.html.twig", so "@KreyuDataTable/theme/daisyui/column/number.html.twig" is skipped.

- In "data_table/column/weight.html.twig", extend "@KreyuDataTable/column/number.html.twig" instead. It renders the copy of the table's theme.
```

For a collection column `tags`, the warnings name its entries `tags[]`.

## Upgrading a custom theme

Upgrading from 0.33 or earlier with your own theme or block overrides? The bundle's themes moved to `@KreyuDataTable/theme/`, blocks were renamed, column blocks moved to [column templates](#column-templates), and some variables and markup changed.
**Follow [Migrating custom themes](https://github.com/Kreyu/data-table-bundle/blob/main/CHANGELOG.md#migrating-custom-themes) in the changelog.** It maps every renamed and removed block.
