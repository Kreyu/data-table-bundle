### `header_row_style`

- **type**: `null`, `callable` or `OpenSpout\Common\Entity\Style\Style`
- **default**: `null`

Sets the style of the header row.

### `header_cell_style`

- **type**: `null`, `callable` or `OpenSpout\Common\Entity\Style\Style`
- **default**: `null`

Sets the style of each header cell.

### `value_row_style`

- **type**: `null`, `callable` or `OpenSpout\Common\Entity\Style\Style`
- **default**: `null`

Sets the style of each value row.

### `value_cell_style`

- **type**: `null`, `callable` or `OpenSpout\Common\Entity\Style\Style`
- **default**: `null`

Sets the style of each value cell.

A callable picks the style per row or cell. It gets the row or cell view and the exporter options, and returns a `Style` or `null`.
`null` writes the row or cell without a style.

```php
use Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type\XlsxExporterType;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;

$builder
    ->addExporter('xlsx', XlsxExporterType::class, [
        'header_row_style' => (new Style())->setFontBold(),
        'value_cell_style' => function (ColumnValueView $view, array $options): ?Style {
            return $view->vars['value'] < 0 ? (new Style())->setFontColor(Color::RED) : null;
        },
    ])
;
```
