<script setup>
    import ExporterTypeOptions from "../options/exporter.md";</script>

# PhpSpreadsheet PdfExporterType

The [`PdfExporterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Bridge/PhpSpreadsheet/Exporter/Type/PdfExporterType.php) represents an exporter that uses an [PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet) PDF writer.

## Options

### `library`

- **type**: `string`
- **allowed values**: `'dompdf'`, `'mpdf'`, `'tcpdf'`

This option is required. It sets the library that renders the PDF.
Install the matching package first: `dompdf/dompdf`, `mpdf/mpdf` or `tecnickcom/tcpdf`.
The exported file ends in `.pdf` with every library.

```php
use Kreyu\Bundle\DataTableBundle\Bridge\PhpSpreadsheet\Exporter\Type\PdfExporterType;

$builder
    ->addExporter('pdf', PdfExporterType::class, [
        'library' => 'dompdf',
    ])
;
```

### `orientation`

- **type**: `string`
- **default**: `'default'`
- **allowed values**: `'default'`, `'landscape'`, `'portrait'`

Sets the page orientation.

## Inherited options

The PDF exporter is built on the HTML exporter, so it also takes every [HtmlExporterType option](./html.md#options).

<ExporterTypeOptions />
