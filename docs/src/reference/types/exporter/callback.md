<script setup>
    import ExporterTypeOptions from "./options/exporter.md";
</script>

# CallbackExporterType

The [`CallbackExporterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Exporter/Type/CallbackExporterType.php) represents an exporter that uses a given callback as its handler.

## Options

### `callback`

- **type**: `callable`

This option is required.
The callback gets the data table view, the exporter, the filename and the exporter options, and returns an `ExportFile`.

```php
use Kreyu\Bundle\DataTableBundle\Exporter\Type\CallbackExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Kreyu\Bundle\DataTableBundle\DataTableView;

$builder
    ->addExporter('txt', CallbackExporterType::class, [
        'callback' => function (DataTableView $view, ExporterInterface $exporter, string $filename, array $options): ExportFile {
            // ...
        },
    ])
;
```

## Inherited options

<ExporterTypeOptions />
