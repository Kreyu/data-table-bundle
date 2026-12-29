<script setup>
    import ColumnTypeOptions from "./options/column.md";
</script>

# HtmlColumnType

The [`HtmlColumnType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Column/Type/HtmlColumnType.php) represents a column with value displayed as HTML.

## Options

### `raw`

- **type**: `bool`
- **default**: `true`

Defines whether the value should be rendered as raw HTML.

For example, if your column contains a string `<strong>Foo</strong>`:
- setting it to `true` will render the value as a bold text: **Foo**
- setting it to `false` will render the value as a plain text: `<strong>Foo</strong>`

::: danger Raw HTML is not escaped
Text typed by your users can contain scripts that run in other users' browsers.
**Use this column only for HTML you wrote or sanitized yourself.**
For user content, set `raw` to `false`, or `strip_tags` to `true` with a short `allowed_tags` list.
:::

### `strip_tags`

- **type**: `bool`
- **default**: `false`

Defines whether the tags should be stripped. Internally uses Twig's [`striptags`](https://twig.symfony.com/doc/3.x/filters/striptags.html) filter.

For example, if your column contains a string `<strong>Foo</strong>`:
- setting it to `true` will render the value as a simple text: Foo
- setting it to `false` will render the value as is: `<strong>Foo</strong>`

Exports keep the tags, whatever this option says. To strip them there, set it in the [`export`](#export) option:

```php
use Kreyu\Bundle\DataTableBundle\Column\Type\HtmlColumnType;

$builder
    ->addColumn('description', HtmlColumnType::class, [
        'export' => [
            'strip_tags' => true,
        ],
    ])
;
```

### `allowed_tags`

- **type**: `null`, `string` or `string[]`
- **default**: `null`

Defines tags which should not be stripped if `strip_tags` is set to `true`, e.g. `<br><p>`.

For example, if your column contains a string `<strong>Foo</strong><br/>`:
- setting it to `"<strong>"` will render the value as: `<strong>Foo</strong>`
- setting it to `"<strong><br>"` will render the value as: `<strong>Foo</strong><br/>`
- setting it to `["<strong>", "<br>"]` will render the value as: `<strong>Foo</strong><br/>`
- setting it to `null` (by default) will render the value as: `Foo`

> [!WARNING]
> In Twig, this option is ignored if `strip_tags` option is set to `false`.

## Inherited options

<ColumnTypeOptions/>
