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
    theme: bootstrap_5   # base, bootstrap_5, tabler, daisyui or tailwind
    icons: ux            # none (default), ux or webfont
    themes:
      - 'themes/data_table.html.twig'
```

```php [PHP]
// config/packages/kreyu_data_table.php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'theme' => 'bootstrap_5', // base, bootstrap_5, tabler, daisyui or tailwind
            'icons' => 'ux',          // none (default), ux or webfont
            'themes' => [
                'themes/data_table.html.twig',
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
      - '@KreyuDataTable/themes/bootstrap_5.html.twig'
      - '@KreyuDataTable/themes/bootstrap_icons_ux.html.twig'
      - 'themes/data_table.html.twig'
```

- Your own `themes` come after the shipped theme and override it.
- If you list a theme twice, it's used once.
- `icons` needs `theme`. Without a `theme`, it adds nothing.
- With no `theme` and no `themes`, tables use `@KreyuDataTable/themes/base.html.twig` and `@KreyuDataTable/themes/icons_none.html.twig`.

| `theme`       | Theme file                                    | Styles for                                                              |
|---------------|-----------------------------------------------|-------------------------------------------------------------------------|
| `base`        | `@KreyuDataTable/themes/base.html.twig`        | Plain HTML, no CSS framework                                            |
| `bootstrap_5` | `@KreyuDataTable/themes/bootstrap_5.html.twig` | [Bootstrap 5](https://getbootstrap.com/docs/5.0/)                       |
| `tabler`      | `@KreyuDataTable/themes/tabler.html.twig`      | [Tabler UI Kit](https://tabler.io/), built on `bootstrap_5`             |
| `daisyui`     | `@KreyuDataTable/themes/daisyui.html.twig`     | [daisyUI 5](https://daisyui.com/) on Tailwind CSS 4, see [daisyUI theme](#daisyui-theme) |
| `tailwind`    | `@KreyuDataTable/themes/tailwind.html.twig`    | [Tailwind CSS 4](https://tailwindcss.com/), see [Tailwind theme](#tailwind-theme) |

`base` renders every feature as plain HTML, with no CSS. That covers global and batch actions, row dropdowns, filters, export, personalization and column groups.
Dialogs are native `<dialog>` elements, and dropdowns and the filter panel are `<details>` elements.
The other themes extend it, so it's also the place to start a theme for another CSS framework. Extend it and override only the blocks you style:

```twig
{# templates/themes/data_table.html.twig #}
{% extends '@KreyuDataTable/themes/base.html.twig' %}

{% block table %}
    {% with { table_attr: { class: 'my-table' } } %}
        {{ parent() }}
    {% endwith %}
{% endblock %}
```

The [Twig reference](../../reference/twig.md#action-bar-blocks) lists the blocks above the table.

::: warning Theme order matters
Each theme overrides the themes before it. Put the most specific theme last.
:::

## Icon themes

`icons` adds the icon theme that matches your `theme`:

| `theme`             | `icons: ux`                                          | `icons: webfont`                                          |
|---------------------|------------------------------------------------------|-----------------------------------------------------------|
| `bootstrap_5`       | `@KreyuDataTable/themes/bootstrap_icons_ux.html.twig` | `@KreyuDataTable/themes/bootstrap_icons_webfont.html.twig` |
| `tabler`            | `@KreyuDataTable/themes/tabler_icons_ux.html.twig`    | `@KreyuDataTable/themes/tabler_icons_webfont.html.twig`    |
| any other           | `@KreyuDataTable/themes/icons_ux.html.twig`           | `@KreyuDataTable/themes/icons_webfont.html.twig`           |

`icons: none` adds `@KreyuDataTable/themes/icons_none.html.twig`, which renders no icons.
If you write out the theme list yourself, add one of these icon themes. Without one, tables that show an icon throw, because no theme has the `icon` block.

Bootstrap themes use [Bootstrap Icons](https://icons.getbootstrap.com/), Tabler themes use [Tabler Icons](https://tabler.io/icons).
You can also list any of these files in `themes` yourself, for example to pair Tabler with Bootstrap Icons.

`ux` renders icons through [Symfony UX Icons](https://symfony.com/bundles/ux-icons). **Install `symfony/ux-icons` and import each icon you use:**

```shell
symfony console ux:icon:import bi:check
```

The generic `icons_ux.html.twig` also renders icons stored in your project:

- `user-profile` renders `assets/icons/user-profile.svg`
- `admin:user-profile` renders `assets/icons/admin/user-profile.svg`

See the [Symfony UX Icons documentation](https://symfony.com/bundles/ux-icons/current/index.html#loading-icons) for how icons are loaded.

`webfont` renders icons as `<i>` elements with CSS classes. **Add the icon font's CSS to your page.**
Bootstrap's `check` icon renders as `<i class="bi bi-check"></i>`.
The generic `icons_webfont.html.twig` takes full class names, so write `bi bi-check` instead of `check`.

## daisyUI theme

The theme is built for daisyUI 5 and Tailwind CSS 4. Modals and confirmations are native `<dialog>` elements. Filters sit in a collapse that opens on its own while non-search filters are active.

1. `config/packages/kreyu_data_table.yaml`, with the generic icon theme and Symfony's daisyUI form theme:

   ```yaml
   kreyu_data_table:
     defaults:
       theme: daisyui
       icons: ux
       form_themes:
         - 'daisyui_5_layout.html.twig'
   ```

   The theme doesn't style form fields (filters, export), so the [form theme](#your-form-themes) does. It applies only inside the tables' forms.

   > `daisyui_5_layout.html.twig` ships with Symfony 8.1+. On Symfony 6, 7 and 8.0, drop `form_themes`: filter and export inputs stay unstyled until you add your own form theme.

   > If some tables use another theme, set the [`form_themes`](../../reference/types/data-table.md#form-themes) option on the daisyUI tables instead of the default. Don't add the form theme to `twig.form_themes`: it restyles the forms of your other tables too.

2. Your Tailwind entry CSS. Tailwind doesn't scan `vendor/`, so point it at the theme, its SVG icons, its column templates and Symfony's daisyUI form theme:

   ```css
   @import "tailwindcss";
   @plugin "daisyui";

   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/themes/daisyui.html.twig";
   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/themes/_svg_icons.html.twig";
   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/themes/daisyui";
   @source "../../vendor/symfony/twig-bridge/Resources/views/Form/daisyui_5_layout.html.twig";
   ```

   The paths are relative to the CSS file. Adjust them if yours isn't in `assets/styles/`. On Symfony 6, 7 and 8.0, drop the last `@source` line.

3. `assets/controllers.json`: keep the `dialog` controller enabled. Modal actions, confirmations, export and personalization use it.

> Dropdown actions open as a [popover](https://daisyui.com/components/dropdown/) placed with CSS anchor positioning, so the scrolling table doesn't clip them.

## Tailwind theme

The theme is built for plain Tailwind CSS 4. The page needs Tailwind and nothing else: no plugin, no component library, no extra CSS. The theme styles filter and export fields itself, so it needs no form theme. Modals and confirmations are native `<dialog>` elements. Filters sit in a collapse that opens on its own while non-search filters are active.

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

   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/themes/tailwind.html.twig";
   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/themes/_svg_icons.html.twig";
   @source "../../vendor/kreyu/data-table-bundle/src/Resources/views/themes/tailwind";
   ```

   The paths are relative to the CSS file. Adjust them if yours isn't in `assets/styles/`.

3. `assets/controllers.json`: keep the `dialog` controller enabled. Modal actions, confirmations, export and personalization use it.

Dark mode uses Tailwind's `dark:` variant. By default it follows the system setting. To switch it with a `dark` class on `<html>` instead, add this to your entry CSS:

```css
@custom-variant dark (&:where(.dark, .dark *));
```

> Dropdown actions open as a popover placed with CSS anchor positioning, so the scrolling table doesn't clip them.

## Tables inside `prose`

Nothing to do. The daisyUI and Tailwind themes put `not-prose` on the table, so [Tailwind Typography](https://github.com/tailwindlabs/tailwindcss-typography) leaves it alone inside a `prose` element. daisyUI also sets the table's text color and line height, so it doesn't take the article's.

Bootstrap has no `prose` class. Tabler's `.prose` and `.markdown` don't restyle tables nested in other elements, but the table inherits their larger font size (16 px instead of 14 px).

## Popovers and tooltips

The bundle's own popups stay whole in every theme: dropdown menus, the tooltip of a [disabled action](../../reference/types/action/action.md#disabled-reason) and modals. The filter panel doesn't cut off a date picker or an autocomplete list either.

**The table itself scrolls sideways when it's wider than its box**, in every theme but base. CSS can't scroll one direction and let content overflow in the other, so the scrolling box also cuts off anything that sticks out above or below the table:

- the date picker of a [header filter](filtering.md) in a table with few rows
- a CSS tooltip in the last row, such as daisyUI's `tooltip tooltip-bottom`

Bootstrap documents the same limit for `.table-responsive`.

**Open such popups in the browser's top layer, or with `position: fixed`**: the [Popover API](https://developer.mozilla.org/en-US/docs/Web/API/Popover_API) (`popover` attribute), a `<dialog>`, a Bootstrap tooltip, or your widget's option that attaches the popup to `<body>`. These aren't cut off.

A CSS tooltip that opens upward (`tooltip-top`, daisyUI's default) stays whole while it's shorter than the rows and header above it.

## Your form themes

The table's forms render with the data table theme as their form theme: filter panel, header filters, search, export and personalization. Form themes from `twig.form_themes` lose to it there.

**List the form themes that must win in `form_themes`.** They're applied after the data table theme:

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
            '@KreyuDataTable/themes/bootstrap_5.html.twig',
            '@KreyuDataTable/themes/bootstrap_icons_ux.html.twig',
            'themes/data_table.html.twig',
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
                    '@KreyuDataTable/themes/bootstrap_5.html.twig',
                    '@KreyuDataTable/themes/bootstrap_icons_ux.html.twig',
                    'themes/data_table.html.twig',
                ],
            ],
        );
    }
}
```

`themes` replaces the configured list, so list the shipped theme too.

Or in the Twig template that renders the table, with the `data_table_theme` tag. It adds themes after the table's own:

```twig
{% data_table_theme products 'themes/data_table.html.twig' %}

{{ data_table(products) }}
```

Pass several themes with `with`:

```twig
{% data_table_theme products with [
    '@KreyuDataTable/themes/bootstrap_5.html.twig',
    '@KreyuDataTable/themes/bootstrap_icons_ux.html.twig',
    'themes/data_table.html.twig',
] %}

{{ data_table(products) }}
```

Add `only` to drop the configured themes and use only the given ones:

```twig
{% data_table_theme products with ['themes/data_table.html.twig'] only %}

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

## Customizing a theme

Create a template that extends a shipped theme and override its blocks:

```twig
{# templates/themes/data_table.html.twig #}
{% extends '@KreyuDataTable/themes/bootstrap_5.html.twig' %}

{% block column_header_label %}
    <span class="text-uppercase">{{ parent() }}</span>
{% endblock %}
```

Then add it to `themes` after the shipped theme, as shown in [Selecting a theme](#selecting-a-theme).

Your theme can also start from scratch, without `extends`. Its blocks can't call `parent()` then.

Column headers are still theme blocks: `column_header`, `column_header_label`, `column_header_filter` and the sort arrows `sort_arrow_none`, `sort_arrow_asc` and `sort_arrow_desc`.
Column values aren't. They come from [column templates](#column-templates).
See the [Twig reference](../../reference/twig.md#column-templates) for themed column templates and the `icon` block.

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

> `bootstrap_5` and `tabler` overwrite `label_attr`, so it only applies to themes built on `base`. `active_filters_attr` works in every theme, but a `class` there replaces Bootstrap's default `d-flex flex-wrap gap-1`.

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

> `bootstrap_5` and `tabler` render Bootstrap modals, so the dialog variables only apply to themes built on `base`.

## Rendering HTML attributes

The `attributes` macro in `@KreyuDataTable/themes/base.html.twig` renders HTML attributes from an array:

```twig
{% from '@KreyuDataTable/themes/base.html.twig' import attributes %}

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
{% from '@KreyuDataTable/themes/base.html.twig' import attributes %}

<span {{ attributes({ id: 'foo', class: 'text-center' }) }}></span>

{# Rendered as: #}
<span  id="foo" class="text-center"></span>
```

Attributes set to `false` aren't rendered:

```twig
{% from '@KreyuDataTable/themes/base.html.twig' import attributes %}

<span{{ attributes({ foo: false }) }}></span>

{# Rendered as: #}
<span></span>
```

Attributes set to `true` or an empty string render without a value:

```twig
{% from '@KreyuDataTable/themes/base.html.twig' import attributes %}

<input{{ attributes({ disabled: true, readonly: '' }) }}></input>

{# Rendered as: #}
<input disabled readonly></input>
```

`class` and `id` are the exceptions: set to an empty string, they aren't rendered at all:

```twig
{% from '@KreyuDataTable/themes/base.html.twig' import attributes %}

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

## Rendering blocks from other themes

Twig's `block()` only sees the current template. Use `data_table_theme_block()` to render the block from the last theme that defines it.
Take a table with two themes:

```twig
{# themes/theme-a.html.twig #}

{% block column_header %}
    {{ block('column_label') }}
{% endblock %}

{% block column_label %}
    Label A
{% endblock %}
```

```twig
{# themes/theme-b.html.twig #}

{% block column_label %}
    Label B
{% endblock %}
```

`column_header` renders "Label A", because `block()` doesn't know about theme B. With `data_table_theme_block()` it renders "Label B":

```twig
{# themes/theme-a.html.twig #}

{% block column_header %}
    {{ data_table_theme_block(data_table, 'column_label') }}
{% endblock %}

{% block column_label %}
    Label A
{% endblock %}
```

`data_table_theme_block()` passes the current context on, so `attr` can render twice:

```twig
{% block column_header %}
    {% set attr = { class: 'text-center' } %}

    <span{{ _self.attributes(attr) }}>
        {{ data_table_theme_block(data_table, 'column_label') }}
    </span>
{% endblock %}

{% block column_label %}
    {# When rendered from "column_header", the variable "attr" equals { class: 'text-center' } #}
    <span{{ _self.attributes(attr) }}>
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
    {% set attr = { class: 'text-center' } %}

    <span{{ _self.attributes(attr) }}>
        {{ data_table_theme_block(data_table, 'column_label', resetAttr = true) }}
    </span>
{% endblock %}

{% block column_label %}
    {# When rendered from "column_header", the variable "attr" now equals [] #}
    <span{{ _self.attributes(attr) }}>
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
| `ActionsColumnType`    | `actions.html.twig`         | `column.html.twig`     | `daisyui`, `tailwind`                 |

- `column.html.twig` renders the value in a `<span>`, translated when the column is translatable. Its `header` block renders the theme's `column_header` block, so header markup, label and header filter stay in the theme.
- `checkbox.html.twig` overrides `header` with the select-all checkbox.
- Themed copies live in `@KreyuDataTable/themes/<theme>/column/` and replace the plain template for tables that use that theme. `tabler` extends `bootstrap_5`, so it also uses the Bootstrap copies. See [Writing a theme's column templates](#writing-a-theme-s-column-templates).

If your custom column type sets no `template`, it renders with its parent type's template.
The [Twig reference](../../reference/twig.md#column-value-variables) lists the variables a `value` block can use.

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
<i class="bi bi-box"></i> <span>12.5</span>
```

To change the header, override the `header` block the same way and call <code v-pre>{{ parent() }}</code> to keep the theme's `column_header` markup.

To add something inside the header cell, next to the label, define a `label` block. It replaces the label and keeps the cell, the sort link and the header filter:

```twig
{% block label %}
    <span>{{ label|trans(translation_parameters, translation_domain) }}</span>
    {{ include('data_table/_weight_legend.html.twig') }}
{% endblock %}
```

## Theming a custom column

The number above isn't right-aligned under Bootstrap, but a plain number column is. Bootstrap's alignment lives in `@KreyuDataTable/themes/bootstrap_5/column/number.html.twig`, and `weight.html.twig` extends the plain `@KreyuDataTable/column/number.html.twig`.

If your custom column template extends a plain template, it doesn't get a theme's styling of that template. Fix it one of two ways.

Extend the theme's copy by name, if the template is only used with that theme:

```diff
 {# templates/data_table/column/weight.html.twig #}
-{% extends '@KreyuDataTable/column/number.html.twig' %}
+{% extends '@KreyuDataTable/themes/bootstrap_5/column/number.html.twig' %}
```

```html
<i class="bi bi-box"></i> <div class="text-end"><span>12.5</span></div>
```

Or keep `weight.html.twig` theme-neutral and give your own theme a copy of it.

1. `templates/themes/data_table.html.twig`: extend the shipped theme:

   ```twig
   {% extends '@KreyuDataTable/themes/bootstrap_5.html.twig' %}
   ```

2. `config/packages/kreyu_data_table.yaml`: list a directory for your theme:

   ::: code-group
   ```yaml [YAML]
   kreyu_data_table:
     column_template_paths:
       'themes/data_table.html.twig':
         - 'themes/data_table/column'
   ```

   ```php [PHP]
   // config/packages/kreyu_data_table.php
   $container->extension('kreyu_data_table', [
       'column_template_paths' => [
           'themes/data_table.html.twig' => ['themes/data_table/column'],
       ],
   ]);
   ```
   :::

3. `templates/themes/data_table/column/data_table/column/weight.html.twig`: the copy goes under the column's full template name, `data_table/column/weight.html.twig`, inside that directory. Extend the column's template and add the theme's styling:

   ```twig
   {% extends 'data_table/column/weight.html.twig' %}

   {% block value %}
       <div class="text-end">{{ parent() }}</div>
   {% endblock %}
   ```

4. Add `themes/data_table.html.twig` to `themes`, as in [Selecting a theme](#selecting-a-theme).

Every table that uses your theme now renders the weight column through the themed copy:

```html
<div class="text-end"><i class="bi bi-box"></i> <span>12.5</span></div>
```

Tables without your theme render `weight.html.twig` as is.

## Writing a theme's column templates

Themes style columns through themed copies of column templates. The copies live in directories listed per theme in the [`column_template_paths`](../../reference/configuration.md#column-template-paths) config. The bundle presets the shipped themes, as if you wrote:

```yaml
kreyu_data_table:
  column_template_paths:
    '@KreyuDataTable/themes/bootstrap_5.html.twig':
      - '@KreyuDataTable/themes/bootstrap_5/column'
```

```twig
{# @KreyuDataTable/themes/bootstrap_5/column/number.html.twig #}
{% extends '@KreyuDataTable/column/number.html.twig' %}

{% block value %}
    <div class="text-end">{{ parent() }}</div>
{% endblock %}
```

- **Put each copy where the bundle looks for the template it replaces.** Bundle templates keep only their file name. Other templates keep their full name, without a leading `@`:

  | Column `template`                         | Themed copy                                      |
  |-------------------------------------------|--------------------------------------------------|
  | `@KreyuDataTable/column/number.html.twig` | `<directory>/number.html.twig`                   |
  | `data_table/column/weight.html.twig`      | `<directory>/data_table/column/weight.html.twig` |
  | `@Acme/column/price.html.twig`            | `<directory>/Acme/column/price.html.twig`        |

  So a theme's `number.html.twig` replaces only the bundle's number template. Columns whose template is `app/number.html.twig` keep rendering it.
- **Extend the template you replace and wrap <code v-pre>{{ parent() }}</code>.** Extend another theme's copy by name to build on it, the way `tabler`'s `checkbox.html.twig` extends `@KreyuDataTable/themes/bootstrap_5/column/checkbox.html.twig`.
- Themes also use the directories of the themes they extend with `{% extends %}`, after their own. Themes that extend `tabler` look in their own directories, then Tabler's, then Bootstrap 5's.
- Entries for a shipped theme add to its directory. Within one theme, later directories win over earlier ones.

For each column, the bundle walks the table's themes from the last to the first. For each theme, it checks the theme's own directories from the last one up, then those of the themes it extends. It renders the first copy it finds, or the column's `template` when there's none.

## Profiler warnings

In debug mode, the profiler warns about every column that skips a theme's copy of a template it extends.
For example, `weight.html.twig` from [Extending a column](#extending-a-column) extends the plain `@KreyuDataTable/column/number.html.twig`, so under Bootstrap it skips Bootstrap's right-aligned copy.

The _Data Tables_ toolbar item then turns yellow. It shows a warning icon with the number of warnings next to the number of data tables.
The _Data Tables_ panel lists each warning in a _Theme warnings_ table: the data table, the column, the template the column renders, the theme copy it skips and two fixes:

```
Column "weight" renders "data_table/column/weight.html.twig", which extends "@KreyuDataTable/column/number.html.twig", so the theme's "@KreyuDataTable/themes/bootstrap_5/column/number.html.twig" is skipped.

- In "data_table/column/weight.html.twig", extend "@KreyuDataTable/themes/bootstrap_5/column/number.html.twig" instead of "@KreyuDataTable/column/number.html.twig".
- Or create "<directory>/data_table/column/weight.html.twig" that extends "data_table/column/weight.html.twig", in a directory listed for "@KreyuDataTable/themes/bootstrap_5.html.twig" or for a theme that extends it in "kreyu_data_table.column_template_paths".
```

Both fixes are shown in [Theming a custom column](#theming-a-custom-column).
When your theme has a copy of the column's template, the profiler knows you've styled the column for that theme, so it stops warning about the theme your theme extends.

For a collection column `tags`, the warnings name its entries `tags[]`.
When a template the column extends fails to load, the warning shows the Twig error instead.

## Upgrading a custom theme

Columns no longer render from theme blocks. **Move each column block of your theme into a column template:**

| Removed                                                         | Use instead                                                                    |
|-----------------------------------------------------------------|--------------------------------------------------------------------------------|
| `column_value` theme block                                      | `value` block of a themed `column.html.twig`                                   |
| `column_<type>_value` theme block                               | `value` block of a themed `<type>.html.twig`                                   |
| `column_<type>_header` theme block                              | `header` block of a themed `<type>.html.twig`                                  |
| `kreyu_data_table_column_value` theme block                     | `value` block of the column's template                                         |
| `kreyu_data_table_column_header` theme block                    | `column_header` theme block                                                    |
| `column_template_paths` theme block                             | [`column_template_paths` config](../../reference/configuration.md#column-template-paths) |
| `block_prefix` column option                                    | [`template` column option](#extending-a-column)                                |
| `block_name` and `block_theme` variables in column blocks       | none; column templates render their own blocks                                 |

`column_header`, `column_header_label` and `column_header_filter` are still theme blocks and need no change.

If your theme still defines one of the removed blocks, the bundle throws a `LogicException` as soon as a column renders. The message names the block and where to move it:

```
Data table theme "themes/data_table.html.twig" defines block "column_number_value", which columns no longer render. Move it to block "value" of a "number.html.twig" column template, in a directory listed for the theme in "kreyu_data_table.column_template_paths".
```

To fix it, remove the block from your theme:

```diff
 {# templates/themes/data_table.html.twig #}
 {% extends '@KreyuDataTable/themes/bootstrap_5.html.twig' %}

-{% block column_number_value %}
-    <strong>{{ parent() }}</strong>
-{% endblock %}
```

List a directory for your theme:

```yaml
# config/packages/kreyu_data_table.yaml
kreyu_data_table:
  column_template_paths:
    'themes/data_table.html.twig':
      - 'themes/data_table/column'
```

Move the block's markup into a column template there:

```twig
{# templates/themes/data_table/column/number.html.twig #}
{% extends '@KreyuDataTable/themes/bootstrap_5/column/number.html.twig' %}

{% block value %}
    <strong>{{ parent() }}</strong>
{% endblock %}
```

Extend the template your old `parent()` reached: the theme's copy when your theme extends a theme that has one, the plain `@KreyuDataTable/column/<type>.html.twig` otherwise.
For your own column types, drop the `column_<prefix>_value` block and set the type's `template` option, as in [Extending a column](#extending-a-column).

::: warning Other changes to custom themes
- Link, button, form and dropdown item actions with `confirmation` set now render their dialog in `base`. Confirmation stays opt-in.
  Your block renders its own confirmation, then calls `parent()`? **Turn the built-in one off:**
  ```twig
  {% with { confirmation: false } %}
      {{ parent() }}
  {% endwith %}
  ```
- `base` now shows active filter chips in `action_bar`. Your theme renders its own chips outside `action_bar`? They now show twice. **Remove yours, or override `action_bar`.**
- `base` now renders the filter, export and personalization forms, global actions and the batch action bar in `action_bar`. Your page calls `data_table_filters_form()`, `data_table_export_form()` or `data_table_personalization_form()` next to a `base` table? **Remove those calls, or the forms show twice.**
- `base` renders dropdown actions as `<details>` with a `<summary>`, no longer as a `<button>` followed by an always visible list.
- `bootstrap-modal` is deprecated. Modal actions and `base` confirmations use the `dialog` controller. **Enable it in `assets/controllers.json`:**
  ```json
  {
      "controllers": {
          "@kreyu/data-table-bundle": {
              "dialog": {
                  "enabled": true
              }
          }
      }
  }
  ```
- The per-page select now submits through the `state` controller's `submit` action, not an inline `onchange`.
  - Refresh the bundle's JS assets. Encore with `file:vendor/kreyu/data-table-bundle/assets`? Reinstall the package (`npm install --force` or `yarn install --force`).
  - Your theme sets `form_attr['data-controller']` on `pagination_per_page_form`? Keep `kreyu--data-table-bundle--state` in it.
  - Your theme sets `select_attr.onchange`? Remove it, or the form submits twice.
:::
