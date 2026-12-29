# Exporter types

The bundle ships these exporter types:

- [Callback](./exporter/callback)
- [Exporter](./exporter/exporter)

## PhpSpreadsheet

The following [PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet) exporter types are natively available in the bundle:

- [Csv](./exporter/php-spreadsheet/csv)
- [Xls](./exporter/php-spreadsheet/xls)
- [Xlsx](./exporter/php-spreadsheet/xlsx)
- [Ods](./exporter/php-spreadsheet/ods)
- [Pdf](./exporter/php-spreadsheet/pdf)
- [Html](./exporter/php-spreadsheet/html)

These types require the PhpSpreadsheet library:

```bash
composer require phpoffice/phpspreadsheet
```

::: warning PhpSpreadsheet turns numeric text into numbers
Text that looks like a number loses its original form: `+420123456789` becomes `420123456789`, `1.10` becomes `1.1` and `1e5` becomes `100000`.
To keep such text (phone numbers, version numbers, codes), use the [OpenSpout](#openspout) exporters.
:::

## OpenSpout

The following [OpenSpout](https://github.com/openspout/openspout) exporter types are natively available in the bundle:

- [Csv](./exporter/open-spout/csv)
- [Xlsx](./exporter/open-spout/xlsx)
- [Ods](./exporter/open-spout/ods)

These types require the OpenSpout library:

```bash
composer require openspout/openspout
```
