### `use_headers`

- **type**: `bool`
- **default**: `true`

Determines whether the exporter should add headers to the output file.

### `pre_calculate_formulas`

- **type**: `bool`
- **default**: `false`

Values that start with `=` are written as plain text. Set this option to `true` to write them as formulas.

CSV has no text cells, so CSV exporters put a single quote in front of such values: `=1+1` becomes `'=1+1`.
They do the same for text that starts with `+`, `-`, `@`, a tab or a carriage return, since spreadsheet apps can run those as formulas too: `@SUM(A1)` becomes `'@SUM(A1)`.
Numbers such as `-12.50` stay as they are.
The spreadsheet app then opens the value as text and doesn't run it.

::: danger Set it to `true` only for data you control
With `true`, text typed by your users can run as a formula when someone opens the exported file.
:::

With `true`, PhpSpreadsheet exporters also calculate each formula and save its result in the file. That can be slow on large exports.
The PhpSpreadsheet CSV exporter writes only the result: `=1+1` becomes `2`.
OpenSpout exporters write the formula without a result, and the spreadsheet app calculates it when the file is opened.

The callback exporter ignores this option.

### `label`

- **type**: `null` or `string`
- **default**: `null`, which shows the exporter name

Sets the label of the exporter, visible in the export action modal.

### `tempnam_dir`

- **type**: `string`
- **default**: the value returned by the `sys_get_temp_dir()` function

Sets the directory used to store temporary file during the export process.
OpenSpout XLSX and ODS exporters also keep their working files there. If the directory isn't local and writable, those files go to the system's temporary directory.

### `tempnam_prefix`

- **type**: `string`
- **default**: `'exporter_'`

Sets the prefix used to generate temporary file names during the export process.