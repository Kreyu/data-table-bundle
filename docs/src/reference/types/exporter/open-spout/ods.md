<script setup>
    import ExporterTypeOptions from "../options/exporter.md";
    import OpenSpoutExporterTypeOptions from "../options/open-spout.md";
</script>

# OpenSpout OdsExporterType

The [`OdsExporterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Bridge/OpenSpout/Exporter/Type/OdsExporterType.php) represents an exporter that uses an [OpenSpout](https://github.com/openspout/openspout) ODS writer.

## Options

### `default_row_style`

- **type**: `OpenSpout\Common\Entity\Style\Style`
- **default**: an unmodified instance of `Style` class

Style applied to all rows. On OpenSpout 5, it styles only the cells that get no row or cell style.

### `should_create_new_sheets_automatically`

- **type**: `bool`
- **default**: `true`

Determines whether new sheets should be created automatically
when the maximum number of rows (1,048,576) per sheet is reached.

### `default_column_width`

- **type**: `null` or `float`
- **default**: `null`

Represents a width that will be applied to all columns by default.

### `default_row_height`

- **type**: `null` or `float`
- **default**: `null`

Represents a height that will be applied to all rows by default.

## Inherited options

<OpenSpoutExporterTypeOptions />

<ExporterTypeOptions />