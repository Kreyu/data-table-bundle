# Unreleased

## Breaking changes

- **Symfony 6.4, 7.4 or 8 is required.** Symfony 6.0–6.3 and 7.0–7.3 are no longer supported. PHP 8.1 stays the minimum.
- **Twig 3.30 or higher is required.** Clear the Twig cache after upgrading: compiled templates call methods that moved. Themes render through Twig's `BlockChain`, new in 3.29. Twig 3.29.0 itself breaks every Symfony form theme, the bundle's filter forms included.
- **On Symfony 6.4, `symfony/twig-bridge` 6.4.16 or higher is required.** Older versions fail to compile the bundle's templates with current Twig ("EmptyNode cannot have children").
- **`symfony/yaml` is required.** The translation catalogs are YAML.
- **`AbstractOpenSpoutExporterType::getStyle()` returns `null` when no style is set.** It returned an empty `Style` before. On OpenSpout 5, an empty `Style` on a cell replaces the row style and `default_row_style`. Subclasses that call it accept `null`:

  ```diff
  -$fontSize = $this->getStyle($view, 'value_cell_style', $options)->getFontSize();
  +$fontSize = $this->getStyle($view, 'value_cell_style', $options)?->getFontSize();
  ```

- **Column values render from one Twig template per column type.** The new `template` column option takes the template's full path. Built-in templates are in `@KreyuDataTable/column/`, yours go in `templates/data_table/column/`. Templates of custom types extend their parent type's template and call `{{ parent() }}`. Themes style columns through their copies of the templates, in `@KreyuDataTable/theme/<theme>/column/` and `templates/data_table/theme/<theme>/column/`. Column theme blocks are removed: see [Migrating custom themes](#migrating-custom-themes).
  - Removed: the `block_prefix` column option. Columns that set it name their template instead:

    ```diff
     $builder->addColumn('weight', NumberColumnType::class, [
    -    'block_prefix' => 'weight',
    +    'template' => 'data_table/column/weight.html.twig',
     ]);
    ```

- **The bundle's theme directory is `theme/`, not `themes/`.** Change the bundle's theme paths in your config, templates and Tailwind `@source` lines: see [Migrating custom themes](#migrating-custom-themes).
- **Custom themes and block overrides need changes** #91. Theme blocks lost their `kreyu_data_table_` prefix, blocks that only rendered another block are gone, `block()` renders from every theme the table lists, and some variables and markup changed. See [Migrating custom themes](#migrating-custom-themes).
- **`data_table_form_aware()` is removed**, deprecated since 0.25, together with `DataTableRendererInterface::renderDataTableFormAware()` and the `kreyu_data_table_form_aware` block. It wrapped the `<table>` in your form, so fields you rendered in cells were submitted with it. That nested forms: row actions with `method: POST` render their own `<form>`, and browsers drop a `<form>` inside another one. Render your form's tag empty next to the table instead, and point the fields and the submit button at it with the HTML `form` attribute. See [Form fields in cells](https://data-table-bundle.swroblewski.pl/docs/components/columns#form-fields-in-cells):

  ```diff
  -{{ data_table_form_aware(products, form, form_variables={ attr: { id: 'products-form' } }) }}
  -<button form="products-form">Save</button>
  +{{ data_table(products) }}
  +{{ form_start(form, { attr: { id: 'products-form' } }) }}
  +    {{ form_widget(form._token) }}
  +    <button>Save</button>
  +{{ form_end(form, { render_rest: false }) }}
  ```

  Wherever you render a field in a cell:

  ```diff
  -{{ form_widget(field) }}
  +{{ form_widget(field, { attr: { form: 'products-form' } }) }}
  ```

- **`base` renders every feature.** Its `action_bar` now holds the title, global actions, search, the filter form, the export and personalization dialogs and the batch action bar. Pages on `base` that also call `data_table_filters_form()`, `data_table_personalization_form()` or `data_table_export_form()` show them twice. Dropdown actions render as `<details>` with a `<summary>`, instead of a `<button>` followed by an always visible list. The `async_placeholder` progress bar has no inline `style`.

  Remove the extra calls from the page:

  ```diff
   {{ data_table(products) }}
  -{{ data_table_filters_form(products.vars.filtration_form) }}
  -{{ data_table_personalization_form(products.vars.personalization_form) }}
  -{{ data_table_export_form(products.vars.export_form) }}
  ```

- **`defaults.themes` is empty by default.** `defaults.theme` is `base`, so tables use `base.html.twig` and `icons_none.html.twig`, then the themes listed in `defaults.themes`.
- **The per-page select (`select_form` block) submits through the `state` Stimulus controller** instead of an inline `onchange`. Enable the controller in `assets/controllers.json`. Encore apps that install the bundle's assets from `file:vendor/kreyu/data-table-bundle/assets` reinstall the package (`npm install --force` or `yarn install --force`). Theme overrides: see [Migrating custom themes](#migrating-custom-themes).

  ```diff
   "@kreyu/data-table-bundle": {
       "state": {
  -        "enabled": false
  +        "enabled": true
       },
  ```

- **Rendering moved from `DataTableExtension` to `DataTableRendererInterface`.** The extension is `final`, takes the renderer and a `UrlQueryParametersResolverInterface` as constructor arguments and no longer has the render, URL and `setDataTableThemes()` methods. Inject the renderer instead:

  ```diff
  -public function __construct(private DataTableExtension $extension) {}
  +public function __construct(private DataTableRendererInterface $renderer) {}

  -$html = $this->extension->renderDataTable($twig, $view);
  +$html = $this->renderer->renderDataTable($twig, $view);
  ```

- **Registries create types on demand.** Their constructors take a PSR-11 container of types and the type extensions grouped by extended type: `(ContainerInterface $types, array $typeExtensions, …)`. Invalid types and type extensions throw when the type is requested, not when the registry is built. Registries built by hand, in tests for example:

  ```diff
   new ColumnRegistry(
  -    [new ColumnType(), new TextColumnType()],
  -    [new TextColumnTypeExtension()],
  +    new ServiceLocator([
  +        ColumnType::class => fn () => new ColumnType(),
  +        TextColumnType::class => fn () => new TextColumnType(),
  +    ]),
  +    [TextColumnType::class => [new TextColumnTypeExtension()]],
       new ResolvedColumnTypeFactory(),
  ```

- **`ExporterTypeInterface::export()` returns `?ExportFile`.** `null` hands the export to the parent type. `ExporterType::export()` returns `null` instead of throwing. `OpenSpoutExporterType` and `PhpSpreadsheetExporterType` no longer define `export()`; they inherit the one that returns `null`.

  Exporter types that return `ExportFile` need no change. Code that calls a type's `export()` itself can get `null`; export through the exporter, which asks the parent types:

  ```diff
  -$file = $exporter->getConfig()->getType()->getInnerType()->export($view, $exporter, $filename, $options);
  +$file = $exporter->export($view, $filename);
  ```

- **`ActionsColumnType` has no constructor argument.** It builds actions with the data table's configured action factory.

  ```diff
  -new ActionsColumnType($actionFactory),
  +new ActionsColumnType(),
  ```

- **`getOption('async_loading')` returns an `AsyncLoading` enum.** The option still accepts `'lazy'` and `'eager'`.

  ```diff
  -if ($config->getOption('async_loading') === 'lazy') {
  +if ($config->getOption('async_loading') === AsyncLoading::Lazy) {
  ```

- **If your application aliases `PersistenceSubjectProviderInterface`, that alias becomes the default subject provider** of every feature. The `kreyu_data_table.filtration.persistence.adapter` and `kreyu_data_table.personalization.persistence.adapter` tags are removed; nothing read them.
- **`ExporterTypeTestCase::createDataTableView()` keys row children `column_0`, `column_1`, …** instead of `0`, `1`, …. Associative rows work too.

  ```diff
  -$cell = $view->valueRows[0]->children[0];
  +$cell = $view->valueRows[0]->children['column_0'];
  ```

- **In `ActionsColumnType`, action `type_options` accept arrays only.** Callables were accepted before but always failed at render.
- **Doctrine ORM 3.7 or higher is required.** The Doctrine bridge uses `OffsetPaginator` instead of the deprecated `Paginator`. Custom implementations must follow the new signatures:
  - `PaginatorFactoryInterface::create(QueryBuilder $queryBuilder, Query $query, array $hints = []): OffsetPaginator`

    ```diff
    -public function create(QueryBuilder $queryBuilder, array $hints = []): Paginator
    +public function create(QueryBuilder $queryBuilder, Query $query, array $hints = []): OffsetPaginator
    ```

  - `DoctrineOrmResultSetFactoryInterface::create(OffsetPaginator $paginator, Query $query, int $batchSize = 5000, bool $withCount = true): ResultSet`. `$withCount = false` reads one row more than the page instead of counting, and sets `hasNextPage` on the result set.

    ```diff
    -public function create(Paginator $paginator, int $batchSize = 5000): ResultSet
    +public function create(OffsetPaginator $paginator, Query $query, int $batchSize = 5000, bool $withCount = true): ResultSet
    ```

  - Exports run the count query once per batch (`OffsetPaginator` always counts), instead of once per export.
- **New interface methods.** Custom implementations of these interfaces must add them:
  - `DataTableInterface`: `setColumnVisibilityGroup()`, `getColumnVisibilityGroup()`, `isDeferred()`, `getTurboFrameId(): string`, `setFiltrationForm(?FormInterface $filtrationForm): static`, `getFiltrationForm(): ?FormInterface` #92
  - `DataTableConfigInterface`: `getPaginationFactory()`, `getColumnVisibilityGroups()`, `getColumnVisibilityGroupParameterName()`, `getGroupBy()`, `isAsync()`, `getAsyncLoading()`, `getFormThemes()`, `getKeyset(): bool|array`, `isKeysetWithoutCount(): bool`, `getCursorParameterName(): string`, `getLabelStrategy(): LabelStrategyInterface`
  - `DataTableConfigBuilderInterface`: `setPaginationFactory()`, `setColumnVisibilityGroups()`, `setGroupBy()`, `setAsync()`, `setAsyncLoading()`, `setParameterNames()`, `setFormThemes()`, `setKeyset(bool|array $keyset): static`, `setKeysetWithoutCount(bool $keysetWithoutCount): static`, `setLabelStrategy(?LabelStrategyInterface $labelStrategy): static`
  - `ResultSetInterface`: `getNextCursor(): ?string`, `getPreviousCursor(): ?string`, `hasNextPage(): ?bool` (`null` = derive it from the total), `getBatches(): iterable` (the items grouped by the query that fetched them; return `[$this->getIterator()]` for one page) #186
  - `PaginationInterface`: `getNextPageCursor(): ?string`, `getPreviousPageCursor(): ?string`
  - `PaginatorFactoryInterface`: `createCursorPaginator(QueryBuilder $queryBuilder, Query $query, int $limit, array $hints = []): CursorPaginator`
  - `DoctrineOrmResultSetFactoryInterface`: `createFromCursorPage(CursorPage $page, bool $withCount): ResultSet`, `createFromCursorBatches(CursorPaginator $paginator, Query $query, CursorPage $firstBatch): ResultSet`
  - `DataTableTypeInterface` and `ResolvedDataTableTypeInterface`: `createDefaultQuery()`
  - `DataTableTypeExtensionInterface`: `buildExportView()`
  - `ResolvedExporterTypeInterface`: `export()`
  - `DataTableDataCollectorInterface`: `collectColumnTemplate()`, `collectColumnTemplateWarning()`, `getColumnTemplateWarningCount()`
- **`DataTableInterface::createFiltrationFormBuilder()` takes no arguments, and `FiltrationDataType` has no `data_table_view` option** #92. Positional calls that still pass a view keep working, since PHP ignores the extra argument. Drop it:

  ```diff
  -$dataTable->createFiltrationFormBuilder($view);
  +$dataTable->createFiltrationFormBuilder();
  ```

  Custom `DataTableInterface` implementations drop the parameter too. Templates still read the table view as `form.vars.data_table_view`.
- **Filter views need the filter attached to a data table.** `FilterType` reads the table's label strategy, so `$filter->createView()` on a filter without a table throws. `FilterTypeTestCase::createFilter()` and `createNamedFilter()` now attach one.
- **Dotted filter names use `:` in URLs.** `filter_products[author.name]` is now sent as `filter_products[author:name]` instead of `filter_products[author__name]`. Bookmarked URLs with the old key no longer apply that filter.
- **Bootstrap 5 and Tabler modal actions render `.modal-dialog` and `.modal-content` themselves.** The response of a modal action's URL goes into `.modal-content`, so it's the header, body and footer only. Responses that still return the `.modal-dialog` show a modal inside a modal. Remove the two outer elements:

  ```diff
  -<div class="modal-dialog">
  -    <div class="modal-content">
           <div class="modal-header">…</div>
           <div class="modal-body">…</div>
  -    </div>
  -</div>
  ```

- **Every theme shows a search button after the search input.** It submits the filter form, like Enter. To remove it, see [Migrating custom themes](#migrating-custom-themes).
- **Bootstrap 5 and Tabler wrap the search input in an `input-group`** instead of a `d-inline-block` `<div>`. They also apply `action_search_attr` to the input now.
- **The Tailwind root no longer has `overflow-hidden`**, so popups aren't cut off. Its first and last children take the rounded corners instead. Content you put in the root that relied on the clipping needs its own rounding.
- **daisyUI and Tailwind roots have the `not-prose` class; daisyUI's also sets `text-base-content` and `leading-normal`.** A `root_attr` class that sets the text color or line height in daisyUI now competes with these.
- **Every theme uses small controls.** Buttons, inputs, selects and pagination are the framework's small size (`btn-sm`, `form-control-sm`, `input-sm`, `pagination-sm`, 32 px in Tailwind). Action buttons don't wrap their label. To get the old size back for one action, set its `attr` class.
- **Actions columns are right-aligned in every theme**, header included. If your theme right-aligned them, drop that override.

- **Bootstrap 5 and Tabler markup changed around the toolbar and pagination.** The toolbar has no `card-actions` wrapper, and `.pagination` sits on the page links' wrapper instead of the whole footer row. CSS that targets those elements needs updating.
- **The `bootstrap-modal` Stimulus controller is deprecated.** Modals and confirmations use the native `<dialog>` element through the new `dialog` controller. Enable it in `assets/controllers.json`:

  ```diff
   "@kreyu/data-table-bundle": {
  +    "dialog": {
  +        "enabled": true
  +    },
       "state": {
  ```

- **`MoneyColumnType` extends `NumberColumnType`** through `getParent()`, so `NumberColumnType` type extensions now apply to money columns too.
- **Exports write values that start with `=` as plain text.** PhpSpreadsheet and OpenSpout exporters wrote them as formulas before, so text typed by a user could run as a formula in the exported file. CSV has no text cells, so the CSV exporters write a leading `'` before text that starts with `=`, `+`, `-`, `@`, a tab or a carriage return (`=1+1` becomes `'=1+1`). Numbers like `-12.50` stay as they are. Set `pre_calculate_formulas` to `true` to export formulas again:

  ```diff
   $builder->addExporter('xlsx', XlsxExporterType::class, [
  +    'pre_calculate_formulas' => true,
   ]);
  ```

- **`pre_calculate_formulas` defaults to `false` and is an option of every exporter.** It was `true` and existed only on the PhpSpreadsheet exporters.
- **`FormActionType` throws when `csrf_token_id` is set and `method` is `GET`.** The token would be sent in the URL. `method` defaults to `GET`, so set it:

  ```diff
   $builder->addRowAction('delete', FormActionType::class, [
  +    'method' => 'POST',
       'csrf_token_id' => 'delete_product',
   ]);
  ```

- **`header_translation_domain`, `value_translation_domain` and the date column `timezone` option reject `true`.** It meant nothing and broke rendering. Remove it:

  ```diff
   $builder->addColumn('name', TextColumnType::class, [
  -    'value_translation_domain' => true,
   ]);
  ```

- **`NumericFilterType` offers greater than, greater than or equal, less than and less than or equal** instead of contains, not contains, starts with and ends with. Tables that set one of the removed operators must change it.

  ```diff
   $builder->addFilter('price', NumericFilterType::class, [
  -    'default_operator' => Operator::Contains,
  +    'default_operator' => Operator::Equals,
   ]);
  ```

- **The date-time filter chip shows no seconds** unless `form_options.with_seconds` is `true`, the same as the form field.
- **`ExportData::fromArray()` exports all pages by default**, like `new ExportData()`. It exported the current page before. To keep that:

  ```diff
   ExportData::fromArray([
       'exporter' => 'xlsx',
  +    'strategy' => ExportStrategy::IncludeCurrentPage,
   ]);
  ```

- **Batch actions write the selected ids to `data-<identifier>` with hyphens.** `identifier_name: product_id` gives `data-product-id`, not `data-product_id`. Scripts that read `dataset.product_id` must read `dataset.productId`.

  ```diff
  -const ids = JSON.parse(link.dataset.product_id);
  +const ids = JSON.parse(link.dataset.productId);
  ```

- **`ArrayProxyQuery` with an explicit total item count treats the data as the current page** and doesn't slice it. Sorting sorts that page only. If you pass every row, drop the count:

  ```diff
  -$query = new ArrayProxyQuery($products, count($products));
  +$query = new ArrayProxyQuery($products);
  ```

- **Number and money columns export numeric strings as numbers.** Doctrine `DECIMAL` values like `'12.50'` become number cells in xlsx and ods instead of text cells.
- **PhpSpreadsheet exporter options `decimal_separator` and `thousands_separator` default to `null`**, PhpSpreadsheet's locale value, and apply to that export only. Before, one export's separators became the default for later exports.
- **Doctrine ORM LIKE comparisons get a `LikePattern` object as their right side.** It adds the `ESCAPE` clause. Transformers extending `AbstractComparisonExpressionTransformer` work unchanged. Custom transformers that wrap `getRightExpr()` themselves must transform `LikePattern::getPattern()` and wrap the result in a new `LikePattern`.

  ```diff
   $right = $expression->getRightExpr();
  -$right = $expr->lower($right);
  +$right = $right instanceof LikePattern
  +    ? new LikePattern($expr->lower($right->getPattern()))
  +    : $expr->lower($right);
  ```

- **Date range filter chips use the translation keys `From %date%` and `Until %date%`** instead of `After %date%` and `Before %date%`, because both dates are included. Rename the keys if your app overrides them. `translations/KreyuDataTable.en.yaml`:

  ```diff
  -After %date%: since %date%
  -Before %date%: up to %date%
  +From %date%: since %date%
  +Until %date%: up to %date%
  ```

- **`PaginationInterface::getTotalItemCount()` and `getPageCount()` return `?int`.** They return `null` on tables with `keyset_without_count`. Custom implementations change the return types:

  ```diff
  -public function getTotalItemCount(): int
  +public function getTotalItemCount(): ?int

  -public function getPageCount(): int
  +public function getPageCount(): ?int
  ```

- **`PaginationContext::$totalItemCount` is `?int`, and the context has `nextPageCursor`, `previousPageCursor` and `hasNextPage`.** Pagination factories that build their own `PaginationInterface` must pass them on. Otherwise keyset links load by offset, and tables with `keyset_without_count` show no next link:

  ```diff
   return new CustomPagination(
       currentPageNumber: $context->currentPageNumber,
       currentPageItemCount: $context->currentPageItemCount,
       totalItemCount: $context->totalItemCount,
       itemNumberPerPage: $context->itemNumberPerPage,
       visiblePagesRange: $context->visiblePagesRange,
  +    nextPageCursor: $context->nextPageCursor,
  +    previousPageCursor: $context->previousPageCursor,
  +    hasNextPage: $context->hasNextPage,
   );
  ```

- **The bundle's URLs drop the `cursor_<name>`, `_kreyu_hash` and `_kreyu_expiration` query parameters.** Sort, filter and page links built on a page that has your own parameters with these names lose them. Rename those parameters.
- **The `Kreyu\Bundle\DataTableBundle\Sorting\Direction` and `SortDirection` enums are removed.** Nothing in the bundle read them. Pass the direction as a string, or as PHP's `\SortDirection` or Doctrine's `Order`:

  ```diff
  -new SortingColumnData('id', Direction::DESC->value);
  +new SortingColumnData('id', 'desc');
  ```

- **`SortingColumnData::setDirection()` takes `mixed`, and invalid directions throw an `InvalidArgumentException`.** The constructor and `setDirection()` accept `'asc'`, `'desc'` and `'none'` in any case, `\SortDirection`, `Order` and `null` (same as `'none'`). Subclasses that override `setDirection()` must widen the parameter:

  ```diff
  -public function setDirection(string $direction): void
  +public function setDirection(mixed $direction): void
  ```

- **Actions in an `ActionsColumnType`'s `actions` option are row actions.** The profiler panel lists them under row actions instead of failing. Their HTML ids and test ids contain `--row-action--` instead of `--global-action--`, and daisyUI and Tailwind style them as row actions. Update selectors that target them #216:

  ```diff
  -page.getByTestId('kreyu-products--global-action--delete--3--confirmation-trigger')
  +page.getByTestId('kreyu-products--row-action--delete--3--confirmation-trigger')
  ```

- **The filter form keeps the current page with `should_reset_to_first_page: false`, and keeps the sorting.** It sent only the page, per-page limit and column group before, so the page fell back to the first one and the sorting was lost. Nothing to edit.
- **`SortingColumnData::getDirection()` returns `?\SortDirection` instead of `'asc'`, `'desc'` or `'none'`.** `null` means the column isn't sorted. Compare against the enum, or call the new `getDirectionValue()` for the string:

  ```diff
  -if ($sortingColumnData->getDirection() === 'desc') {
  +if ($sortingColumnData->getDirection() === \SortDirection::Descending) {
  ```

  ```diff
  -$parameters[$name] = $sortingColumnData->getDirection();
  +$parameters[$name] = $sortingColumnData->getDirectionValue();
  ```

- **The bundle requires `symfony/polyfill-php86`.** It provides `\SortDirection` below PHP 8.6. Nothing to edit.
- **`MakeDataTable` is `final` and takes MakerBundle's `DoctrineHelper` as a constructor argument.** Makers that extended it must copy it instead #41
- **Tabler adds `btn-icon` only to actions with `icon_only`.** An action with an icon and an empty label got the square icon button before. Set the option and give the action a label, which becomes its `title`:

  ```diff
   $builder->addRowAction('edit', ButtonActionType::class, [
  -    'label' => false,
  +    'label' => 'Edit',
       'icon' => 'pencil',
  +    'icon_only' => true,
   ]);
  ```

- **The filter form moved from an inline panel into a modal `<dialog>`** opened by a **Filters** toolbar button. It no longer opens because a filter is active; the button shows the count instead. It still opens on invalid input, but only for errors inside the dialog. The `dialog` Stimulus controller must be enabled, as for export. Theme overrides of the filter blocks: see [Migrating custom themes](#migrating-custom-themes).
  - Bootstrap 5 and Tabler filter rows are `col-12 col-md-6` in a `row g-3` and have no `mb-3`; daisyUI and Tailwind lay the filters out in a two-column grid. Nothing to edit unless your CSS targets the old classes.
  - Tests that opened the panel through `kreyu-filters` click `kreyu-filters-button` and wait for `kreyu-filters-dialog`:

    ```diff
    -await page.getByTestId('kreyu-filters').locator('summary').click();
    +await page.getByTestId('kreyu-filters-button').click();
    +await expect(page.getByTestId('kreyu-filters-dialog')).toBeVisible();
    ```

- **`ValueRowView::$data` has no native type, and `ColumnValueView::getRowData()` has no native return type.** Both were `mixed`, which hid the row type from PhpStorm. A subclass that redeclares `public mixed $data` now fails with "Type of …::$data must not be defined". Drop the type:

  ```diff
   class MyValueRowView extends ValueRowView
   {
  -    public mixed $data;
  +    public $data;
   }
  ```

  Overrides of `getRowData(): mixed` keep working. Reflection reports no type for both: `getType()` and `getReturnType()` return `null` instead of `mixed`.

## Migrating custom themes

Apps with their own data table theme or block overrides. Default themes need nothing.

1. Replace the bundle's `themes/` directory with `theme/` in your config, templates and Tailwind or daisyUI `@source` lines. The bundle doesn't map the old paths:

   `config/packages/kreyu_data_table.yaml`:

   ```diff
    kreyu_data_table:
      defaults:
        themes:
   -      - '@KreyuDataTable/themes/bootstrap_5.html.twig'
   +      - '@KreyuDataTable/theme/bootstrap_5.html.twig'
   ```

   Your theme:

   ```diff
   -{% extends '@KreyuDataTable/themes/bootstrap_5.html.twig' %}
   +{% extends '@KreyuDataTable/theme/bootstrap_5.html.twig' %}
   ```

   `assets/styles/app.css` (for daisyUI, change the `daisyui.html.twig` and `daisyui` lines the same way):

   ```diff
   -@source "../../vendor/kreyu/data-table-bundle/src/Resources/views/themes/tailwind.html.twig";
   -@source "../../vendor/kreyu/data-table-bundle/src/Resources/views/themes/_svg_icons.html.twig";
   -@source "../../vendor/kreyu/data-table-bundle/src/Resources/views/themes/tailwind";
   +@source "../../vendor/kreyu/data-table-bundle/src/Resources/views/theme/tailwind.html.twig";
   +@source "../../vendor/kreyu/data-table-bundle/src/Resources/views/theme/_svg_icons.html.twig";
   +@source "../../vendor/kreyu/data-table-bundle/src/Resources/views/theme/tailwind";
   ```

2. List the blocks your themes define:

   ```bash
   grep -rhoE '\{%-? *block [a-z0-9_]+' templates/ | awk '{print $NF}' | sort -u
   ```

3. Rename or replace each one listed under "Renamed and removed blocks" below. Data tables ignore the old blocks without an error, so their markup disappears. Blocks that call `parent()` keep working after the rename. `kreyu_data_table_action` and form theme blocks such as `kreyu_data_table_filter_data_row` keep their names.
4. Optionally replace `block('…', theme)` with `block('…')`, so the call picks up the block from every theme the table lists.
5. Clear the Twig cache: `bin/console cache:clear`.
6. Check the blocks you override against "Changed variables and markup" below. For CSS that targets theme markup, see the markup changes under [Breaking changes](#breaking-changes).

Each block renders from the table's last theme that defines it, also when another block renders it with `block()`, like Symfony's form themes #91. Themes listed after the shipped theme replace every block they define, without `extends`. Before, blocks the shipped theme rendered with `block('…', theme)` ignored them. `parent()` still follows `extends`, and `block('…', theme)` still renders from that one theme and the themes it extends. `DataTableRenderer` implements `ResetInterface` and caches the blocks per theme list. Each `data_table_*()` function renders the block with the plain name: `data_table()` renders `data_table`, `data_table_pagination()` renders `pagination`.

Renamed blocks keep their markup. `templates/data_table/theme/acme.html.twig`:

```diff
-{% block kreyu_data_table %}
+{% block data_table %}
     {% with { root_attr: { class: 'products-table' } } %}
         {{ parent() }}
     {% endwith %}
 {% endblock %}

-{% block pagination_widget %}
+{% block pagination %}
     <nav class="pagination">{{ parent() }}</nav>
 {% endblock %}
```

<details><summary>Renamed and removed blocks (26)</summary>

| Old block | New block | Note |
|-----------|-----------|------|
| `action_bar_filters` | `action_filter` | Removed. `action_filter` renders the **Filters** button and dialog through `toolbar_dialog` |
| `action_bar_filters_icon` | `action_filter_icon` | Removed. `action_filter_icon` renders the **Filters** button's icon |
| `action_button_control` in `base` | `action_link_control` | Removed from `base`. Overrides that call `parent()` in a theme extending `base` no longer compile; diff below |
| `action_link_dropdown_item_control` in `base` | `action_link_control` | Removed from `base`. Overrides that call `parent()` in a theme extending `base` no longer compile; diff below |
| `checkbox_column_input` in daisyUI | daisyUI's `checkbox.html.twig` column template | Removed |
| `column_<type>_header` | `header` block of a themed `<type>.html.twig` | Removed; columns render from templates, see below |
| `column_<type>_value` | `value` block of a themed `<type>.html.twig` | Removed; columns render from templates, see below |
| `column_value` | `value` block of a themed `column.html.twig` | Removed |
| `end_aligned_column_value` in daisyUI | daisyUI's `number.html.twig` and `money.html.twig` column templates | Removed |
| `filtration_form` | `filtration_form_content` | |
| `filtration_widget` | `filtration_form_content` | Its wrapper `<div>` is now in `filters_form` |
| `kreyu_data_table` | `data_table` | |
| `kreyu_data_table_action_bar` | `action_bar` | |
| `kreyu_data_table_column_header` | `column_header` | Removed |
| `kreyu_data_table_column_label` | `column_header_label` | |
| `kreyu_data_table_column_value` | `value` block of the column's template | Removed |
| `kreyu_data_table_export_form` | `export_form` | |
| `kreyu_data_table_filters_form` | `filters_form` | |
| `kreyu_data_table_form_aware` | `data_table` | Removed with `data_table_form_aware()`. Link the table's fields to your form with the `form` HTML attribute |
| `kreyu_data_table_header_row` | `header_row` | |
| `kreyu_data_table_pagination` | `pagination` | |
| `kreyu_data_table_personalization_form` | `personalization_form` | |
| `kreyu_data_table_table` | `table` | |
| `kreyu_data_table_value_row` | `value_row` | |
| `pagination_widget` | `pagination` | |
| `table_head_row` | `table_head` | Removed. `table_head` renders `<thead>` and the header row itself; diff below |

`table_head` and `filtration_form_content` have more markup than the removed blocks, so move only your additions there:

```diff
-{% block table_head_row %}
-    <tr><th colspan="{{ column_count }}">Products</th></tr>
-    {{ parent() }}
-{% endblock %}
+{% block table_head %}
+    <thead>
+        <tr><th colspan="{{ column_count }}">Products</th></tr>
+        {{ data_table_header_row(header_row) }}
+    </thead>
+{% endblock %}
```

Button and dropdown item actions render `action_link_control` in `base`. Render the link instead of calling `parent()`:

```diff
 {% block action_button_control %}
     {% set attr = attr|merge({ class: 'btn' }) %}
-    {{ parent() }}
+    {{ block('action_link_control') }}
 {% endblock %}
```

Columns render from one template per column type, not from theme blocks. Move each column block of your theme into your theme's copy of the column's template. `column_header`, `column_header_label` and `column_header_filter` are still theme blocks.

The bundle finds your theme's copies by path, so move your theme to `templates/data_table/theme/<name>.html.twig`. `config/packages/kreyu_data_table.yaml`:

```diff
 kreyu_data_table:
   defaults:
     themes:
-      - 'themes/data_table.html.twig'
+      - 'data_table/theme/acme.html.twig'
```

`templates/data_table/theme/acme.html.twig`:

```diff
-{% block column_number_value %}
-    <strong>{{ parent() }}</strong>
-{% endblock %}
```

`templates/data_table/theme/acme/column/number.html.twig`:

```twig
{% extends '@KreyuDataTable/column/number.html.twig' %}

{% block value %}<strong>{{ parent() }}</strong>{% endblock %}
```

Your copy keeps the built-in template's file name. Its `extends '@KreyuDataTable/column/number.html.twig'` renders the next copy in the table's themes, such as Bootstrap 5's, or the plain template if no theme has one. For your own column types, drop the `column_<prefix>_value` block, move it into the `value` block of `templates/data_table/column/<prefix>.html.twig`, and set the type's `template` option to that path.

</details>

<details><summary>Changed variables and markup (14)</summary>

| Blocks | Old | New |
|--------|-----|-----|
| Action blocks | `block_theme` variable | Removed; nothing read it |
| `action_bar` | Your theme renders active filter chips elsewhere | `base` renders them in `action_bar`. Remove yours or override `action_bar`, or they show twice |
| `action_button_control`, `action_link_dropdown_item_control` in Bootstrap 5, Tabler, daisyUI and Tailwind | Call `parent()` | Render `action_link_control` and pass their classes in `base_classes` and `variant_classes` (Bootstrap 5, Tabler) or `link_control_class` (daisyUI, Tailwind). Your `action_link_control` override now applies to them too |
| `action_filter` | `action_bar_filters_attr`, `action_bar_filters_summary_attr` and `action_bar_filters_content_attr` on a `<details data-testid="kreyu-filters">` | `dialog_*` variables of `toolbar_dialog`, such as `dialog_attr` and `dialog_button_attr`, on a button that opens a `<dialog>`; diff below |
| `action_filter` in Bootstrap 5 and Tabler | `attr` on the collapse toggle of the `#<form id>__collapse` element | `dialog_button_attr`. The collapse toggle and element are gone; diff below |
| `action_form_control`, `action_link_control` | Your theme renders the confirmation dialog of link, button, form and dropdown item actions | `base` renders it when the action sets `confirmation`, which stays opt-in (`false` by default). Turn it off around `parent()`; diff below |
| `action_search` | Search input | Input, then the `action_search_submit` button, also in overrides that call `parent()`. Override `action_search_submit` with an empty block to remove the button |
| Column templates | `block_name`, `block_theme` and `theme` variables | Removed |
| `data_table` and every block with a link or form | `<turbo-frame id="kreyu_data_table_{{ name }}">` and `data-turbo-frame="_self"` | The `turbo_frame_id` view variable, from `DataTableInterface::getTurboFrameId()`, so `isRequestFromTurboFrame()` matches the request; diff below |
| `export_form`, `filters_form`, `personalization_form`, `action_search`, `column_header_filter` | Form themes: the theme that defines the block (`_self`); `export_form` only the `form_themes` option | The table's themes, then the `form_themes` option, so a form block in any listed theme applies |
| `filtration_form_content`, `filtration_form_submit` | Submit button inside the fields `<div>` | After it, in the new `filtration_form_footer` block, next to the new `filtration_form_clear` link. Drop wrappers that fit the button into the fields row; diff below |
| `pagination` | Rendered `data_table_pagination(pagination)`; nothing rendered the block | Renders the pagination markup, the former `pagination_widget`. Remove an old override that calls `data_table_pagination()`: it now calls itself |
| `pagination`, `pagination_controls`, `pagination_counters`, `pagination_counters_message` | `page_count` and `total_item_count` are integers | `null` on tables with `keyset_without_count`. `base` shows the controls when there's a previous or next page, and the page numbers and last-page link only with a page count; diff below |
| `pagination_per_page_form`, `select_form` | Inline `onchange` on the select | `data-action="kreyu--data-table-bundle--state#submit"` on the select. Keep it in `select_form` overrides that skip `parent()`, keep `kreyu--data-table-bundle--state` in `form_attr['data-controller']`, and remove `select_attr.onchange`, or the form submits twice |

`action_filter`, styled through the dialog variables:

```diff
-{% block action_bar_filters %}
-    {% with { action_bar_filters_attr: { class: 'filters' }, action_bar_filters_summary_attr: { class: 'filters-toggle' } } %}
+{% block action_filter %}
+    {% with { dialog_attr: { class: 'filters' }, dialog_button_attr: { class: 'filters-toggle' } } %}
         {{ parent() }}
     {% endwith %}
 {% endblock %}
```

`action_filter` in Bootstrap 5 and Tabler:

```diff
 {% block action_filter %}
-    {% with { attr: { class: 'btn btn-sm btn-outline-primary' } } %}
+    {% with { dialog_button_attr: { class: 'btn btn-sm btn-outline-primary' } } %}
         {{ parent() }}
     {% endwith %}
 {% endblock %}
```

Your own confirmation dialog:

```diff
 {% block action_link_control %}
     {% include 'data_table/confirmation_dialog.html.twig' %}
-    {{ parent() }}
+    {% with { confirmation: false } %}{{ parent() }}{% endwith %}
 {% endblock %}
```

Your own Turbo frame or frame target:

```diff
-<turbo-frame id="kreyu_data_table_{{ name }}">
+<turbo-frame id="{{ turbo_frame_id }}">

-<a href="{{ path }}" data-turbo-frame="_self">
+<a href="{{ path }}" data-turbo-frame="{{ data_table.vars.turbo_frame_id }}">
```

`filtration_form_submit` without the wrapper that fit it into the fields row:

```diff
 {% block filtration_form_submit %}
-    <div class="col-12">
         {% with { attr: { class: 'btn btn-primary' } } %}
             {{ parent() }}
         {% endwith %}
-    </div>
 {% endblock %}
```

`pagination` without a page count:

```diff
 {% block pagination %}
-    {% if page_count > 1 %}
+    {% if has_previous_page or has_next_page %}
         {{ block('pagination_controls') }}
     {% endif %}
 {% endblock %}
```

</details>

## Features

- **[Feature]** Keyset pagination for Doctrine ORM tables with the `keyset` option: previous and next links carry a signed cursor (`cursor_<name>`, renamed with `parameter_names.cursor`) and seek with `WHERE` instead of `OFFSET`. `keyset_without_count` also skips the `COUNT` query and shows "Showing 26 - 50" with first, previous and next links. New translation key `Showing %current_page_first_item_index% - %current_page_last_item_index%`; new view variables `cursor_parameter_name`, `next_page_cursor` and `previous_page_cursor` #175
- **[Feature]** Typed rows: write `@extends AbstractDataTableType<Product>` on a type, and PhpStorm, PHPStan, Psalm and Mago know the rows are `Product` in the builder, the query, the result set, event listeners, `getItems()`, the row views and the data table returned by `createDataTable()`. `make:data-table` adds the line when given an entity. Types without it keep `mixed` rows. PHPDoc only
- **[Feature]** Symfony 8, PHP 8.5 and PHP 8.6 support
- **[Feature]** OpenSpout 5 support: the OpenSpout exporters work with `openspout/openspout` 4.23+ and 5.2+. On OpenSpout 5, styles don't merge: a cell's style replaces its row style, and neither merges with `default_row_style`; see the exporting docs
- **[Feature]** Column header filters: set a column's `filter` and `filter_options` options to render a filter in its header (https://github.com/Kreyu/data-table-bundle/pull/239)
- **[Feature]** Column visibility groups: the `column_visibility_groups` option on data tables and columns (https://github.com/Kreyu/data-table-bundle/pull/241)
- **[Feature]** Header filters apply without a submit button: selects, checkboxes and radios on change, text and date fields on Enter. Choosing an operator doesn't submit
- **[Feature]** Filters dialog: every theme shows the filter form in a native modal `<dialog>`, opened by a **Filters** toolbar button with the count of active dialog filters. Two columns of filters, **Clear all filters** and **Filter** in a footer; Esc and a backdrop click close it. Each theme uses its framework's modal styling. New view variables `active_non_search_filter_count` and `has_invalid_non_search_filters`, `toolbar_dialog` variables `dialog_badge`, `dialog_open` and `dialog_size`, an `open` value on the `dialog` Stimulus controller and the `Filters` translation key
- **[Feature]** Row grouping with the data table `group_by` option (https://github.com/Kreyu/data-table-bundle/pull/257). Values are compared with `===`: `DateTime` values with the same date and time form one group, other objects only when they're the same instance, so value objects hydrated per row (UUIDs, money) need a `group_by` callable that returns a scalar. Group headers show enums and translatable values through the `group_label` variable, and dates in the locale's format (`group_label_has_time` adds the time). Locales other than English need the PHP `intl` extension
- **[Feature]** Group footers and group totals: each group ends with a `group_footer` row, rendered by the new `table_body_row_group_footer` block (empty in built-in themes). Group header and footer rows get the group's rows on the current page in the `group_rows` variable, for page totals in Twig. Totals over the whole result come from the table's query in your type's `buildView()`; see the grouping docs #256
- **[Feature]** Data table types can provide their own query with `createDefaultQuery()` (https://github.com/Kreyu/data-table-bundle/pull/252)
- **[Feature]** Deferred data table loading through lazy Turbo frames, with the `async` and `async_loading` options, the `AsyncLoading` enum and `isAsync()` / `getAsyncLoading()` on the config (https://github.com/Kreyu/data-table-bundle/pull/240)
- **[Feature]** Column templates: one Twig template per column type, extended with `{% extends %}` and `{{ parent() }}`, set with the column `template` option as a full path, like `'template' => 'data_table/column/weight.html.twig'`. Your templates go in `templates/data_table/column/`, subdirectories included. Other paths fail when the column is built, with "Move it to …" naming the right path. See [Theming](https://data-table-bundle.swroblewski.pl/docs/features/theming)
- **[Feature]** Themed column templates, found by path: a column on theme `bootstrap_5` renders `templates/data_table/theme/bootstrap_5/column/<file>` if it exists, then, for built-in templates, `@KreyuDataTable/theme/bootstrap_5/column/<file>`, then the template itself. Themes your theme extends are searched too. `kreyu_data_table.template_directory` (default `data_table`, relative to Twig's default path) sets the `templates/data_table/` directory. Missing column templates fail with "Looked in: …", listing every path tried
- **[Feature]** In your column templates, `{% extends '@KreyuDataTable/column/number.html.twig' %}` and `{% embed %}` render the `number.html.twig` of the table's theme, such as Bootstrap 5's copy. To change a built-in column template in every theme, override it the Symfony way in `templates/bundles/KreyuDataTableBundle/column/number.html.twig`
- **[Feature]** `defaults.theme` and `defaults.icons` select a shipped theme and its icon theme with one value each
- **[Feature]** `defaults.theme` also takes the name of your own theme: `theme: acme` uses `templates/data_table/theme/acme.html.twig`. If the file is missing, the container build fails
- **[Feature]** Every table's theme list starts with `base` when it's missing, also after `{% data_table_theme … only %}`. Your theme needs `extends` only to call `parent()`
- **[Feature]** Tailwind CSS 4 theme: `@KreyuDataTable/theme/tailwind.html.twig`
- **[Feature]** `icons_none.html.twig` icon theme that renders no icons
- **[Feature]** The profiler shows each column's template and the paths it looked in. It warns about column templates that extend another theme's copy, such as `@KreyuDataTable/theme/bootstrap_5/column/number.html.twig` on a daisyUI table, with the count in the toolbar
- **[Feature]** Replaceable renderer: decorate or alias `DataTableRendererInterface` and `ColumnTemplateResolverInterface`
- **[Feature]** Custom query parameter names with the `parameter_names` option and `defaults.parameter_names`. Invalid or duplicate names throw when the config is built
- **[Feature]** `base` splits its action bar into blocks that themes restyle with `{{ parent() }}` and `*_attr` variables: `action_bar_header`, `action_bar_title`, `action_bar_toolbar`, `toolbar_dialog_content`, `export_form_fields`, `export_form_submit`, `personalization_form_column_list`, `personalization_form_column_list_items`
- **[Feature]** Exporter types without their own `export()` use their parent type's export
- **[Feature]** `DataTableEvents::POST_EXPORT` event to change or replace the exported file
- **[Feature]** `DataTableEvents::PRE_BATCH` and `POST_BATCH` events around each page or batch of rows, in every data source. `DataTableBatchEvent::getItems()` returns the batch's items, so a listener can clear or detach Doctrine entities between export batches. `ResultSet` takes the batches in the new `batches` argument. Batched Doctrine results don't keep a finished batch, so memory stays flat when the listener clears the entity manager #186
- **[Feature]** Data table type extensions can change the export view with `buildExportView()`
- **[Feature]** `ChainPersistenceClearer`: `PersistenceClearerInterface` clears through every service tagged `kreyu_data_table.persistence.clearer`
- **[Feature]** Service aliases for `RequestHandlerInterface` and `PersistenceSubjectProviderInterface`
- **[Feature]** Doctrine ORM paginator factory, alias resolver, result set factory, expression factory and parameter factory are services with interface aliases; the filter handler is the `kreyu_data_table.doctrine_orm.filter.handler` service
- **[Feature]** `HttpFoundationRequestHandler` steps are `protected`
- **[Feature]** Replaceable pagination factory (`PaginationFactoryInterface`) and the `page_visible_range` option (https://github.com/Kreyu/data-table-bundle/issues/219)
- **[Feature]** daisyUI 5 theme: `@KreyuDataTable/theme/daisyui.html.twig`
- **[Feature]** Native `<dialog>` modals and confirmations, with attribute hooks for the modal, its box, title, description, close and cancel buttons
- **[Feature]** Theme attribute hooks: `root_attr`, `cell_attr`, `value_cell_attr`, `active_filters_attr`, `disabled_attr`
- **[Feature]** `FormActionType` `csrf_token_id` option
- **[Feature]** `disabled` and `disabled_reason` options on every action type. A disabled action renders the new `action_disabled_control` block: a button that does nothing, in the action's style, with the reason as a tooltip (`title` in base, Bootstrap tooltip in Bootstrap 5 and Tabler, daisyUI `tooltip`, an anchored tooltip in Tailwind). It stays reachable with the keyboard
- **[Feature]** `ModalActionType` `size` option: `sm`, `lg`, `xl` or `full`, mapped to each theme's modal widths. Long modal content scrolls inside the modal in every theme
- **[Feature]** `form_themes` data table option and `defaults.form_themes` config. These form themes apply after the data table theme in every form of the table, so an app can replace a filter widget, such as `kreyu_data_table_date_range_widget`, without a data table theme
- **[Feature]** Search button after the search input in every theme (`action_search_submit` and `action_search_submit_icon` blocks, `action_search_submit_attr` variable)
- **[Feature]** `data-testid` on the search input (`kreyu-search-input`), the search button (`kreyu-search-submit`) and the button that opens a confirmation (`kreyu-[identifier]--confirmation-trigger`). Every test id the bundle renders starts with `kreyu-`
- **[Feature]** Column templates can define a `label` block to change what sits inside the header cell next to the sort link and header filter
- **[Feature]** daisyUI and Tailwind tables keep their look inside a Tailwind Typography `prose` element
- **[Feature]** `identifier` view variable on actions
- **[Feature]** `has_active_non_search_filters` view variable and `FiltrationData::hasActiveFiltersExcept()`
- **[Feature]** Date filter chips are formatted in the current locale
- **[Feature]** Personalization supports dotted column names (`author.name`)
- **[Feature]** Sort directions accept PHP's `\SortDirection` and Doctrine's `Order` enums besides `'asc'`, `'desc'` and `'none'` in any case: in `SortingColumnData`, `setDirection()`, `SortingColumnData::fromArray()` and `SortingData::fromArray()`
- **[Feature]** Row action closures get the table's query parameters (filters, sorting, page, items per page, column visibility group) as a second argument, so links can bring the user back to the same table state #188
- **[Feature]** Row details: the data table `row_details` option adds a hidden details row under each row, rendered from `template_path` and `template_vars`, or loaded from `url` into a lazy Turbo frame on first open. The new `RowDetailsActionType` row action opens and closes it, with `aria-expanded` and `aria-controls`, and looks like the theme's other button actions. New `table_body_row_details` block, `row_details` value row variable, `table_body_row_details_attr` theme variable, `Details` translation key and `row-details` Stimulus controller; enable it in `assets/controllers.json` #21
- **[Feature]** Label strategies: the `label_strategy` data table option and `defaults.label_strategy` config set how column, filter and action names become default labels, for example `firstName` → `data_table.column.first_name` translation keys. Implement `LabelStrategyInterface::getLabel(string $name, LabelContext $context)`; `LabelContext` says whether the label is for a column, filter or action. `SentenceLabelStrategy` (`firstName` → `First name`) stays the default #161
- **[Feature]** `route` and `route_params` options on `LinkActionType`, `ButtonActionType` and `FormActionType`, as on `ModalActionType`; row actions take closures. `href` (or `action`) and `route` together throw a `LogicException`, on `ModalActionType` too, which used to ignore `route`. `href` and `action` default to `null` and still render `#` #160
- **[Feature]** `make:data-table` takes an optional entity (`make:data-table ProductDataTableType Product`, or asked interactively) and generates a sortable column for each field with a getter or public property, a Doctrine ORM filter for text, number, boolean and date fields, and default pagination. It lists the fields to add by hand (associations, enum filters, other types) and prints a controller snippet #41
- **[Feature]** `icon_only` option on every action type: the button shows only its icon, with the label as `title` and as visually hidden text (`sr-only` in daisyUI and Tailwind, `visually-hidden` in Bootstrap 5 and Tabler, a plain `<span>` in base, styled through the new `icon_only_label_attr` theme variable). Built-in themes render the button square: `btn-square` in daisyUI, `size-8` in Tailwind, `btn-icon` in Tabler. Actions without an icon ignore it

## Bugfixes

- **[Bugfix]** Invalid filter values show their validation errors in the filter form, which keeps the typed values and opens the filters dialog. Before, the errors were dropped and the form showed the last applied values #92
- **[Bugfix]** Sort and pagination links keep the search term and dotted filter names
- **[Bugfix]** Clear filter links work for dotted filter names
- **[Bugfix]** Dotted filter names no longer throw in the filtration view
- **[Bugfix]** Array data keeps its pagination when sorted after paginating
- **[Bugfix]** Personalization and intl number formatter options work on Symfony 8
- **[Bugfix]** Confirmations on dropdown item actions are no longer ignored
- **[Bugfix]** Dialogs no longer stay open after navigating back with Turbo
- **[Bugfix]** Resolved type factory service aliases point to existing services
- **[Bugfix]** `null` confirmation types no longer break the Bootstrap 5 theme
- **[Bugfix]** The OpenSpout `value_row_style` callable receives the value row instead of the header row
- **[Bugfix]** Doctrine queries selecting a function expression no longer throw when resolving aliases
- **[Bugfix]** Page and per-page URL parameters of `0` or less fall back to `1`. `perPage=0` loaded every row before.
- **[Bugfix]** OpenSpout ODS exports no longer break on a value that starts with `=`
- **[Bugfix]** The bundle boots without DoctrineBundle
- **[Bugfix]** Batch modal actions send the selected rows (https://github.com/Kreyu/data-table-bundle/issues/229, https://github.com/Kreyu/data-table-bundle/pull/244)
- **[Bugfix]** daisyUI theme shows the column visibility group selector and styles header filters
- **[Bugfix]** Row grouping by a date or an enum no longer throws
- **[Bugfix]** `ActionsColumnType` uses the data table's `action_factory`
- **[Bugfix]** The view keeps its `has_header_filters` variable, so Bootstrap 5 top-aligns headers with filters
- **[Bugfix]** Row checkboxes are labeled "Select row" instead of "Select all checkbox"
- **[Bugfix]** The deprecated root-level `themes` config is moved to `defaults.themes` again
- **[Bugfix]** The profiler panel no longer fails on dropdown child actions
- **[Bugfix]** Pagination and sorting cache adapters no longer carry the personalization adapter tag
- **[Bugfix]** PDF exports end in `.pdf` instead of `.dompdf`, `.mpdf` or `.tcpdf`
- **[Bugfix]** PhpSpreadsheet CSV, XLS, ODS and HTML exports no longer end with an empty row
- **[Bugfix]** `ExporterTypeTestCase::createDataTableView()` builds views the exporters can read; values exported empty before
- **[Bugfix]** `FiltrationData::fromArray()` reads `['value' => …, 'operator' => …]` as filter data instead of using the whole array as the value
- **[Bugfix]** `ArrayProxyQuery` with an explicit total item count shows pages after the first
- **[Bugfix]** `header_translation_parameters: null` no longer breaks the header
- **[Bugfix]** Money columns with a `divisor` render an empty value as empty instead of `0`
- **[Bugfix]** Batch elements without an `href`, such as form actions, no longer get an `href="…/null?…"` attribute
- **[Bugfix]** `disabled_attr` applies to disabled pagination links in the Bootstrap 5 and Tabler themes
- **[Bugfix]** Tabler theme keeps `table_attr` set by your theme
- **[Bugfix]** The actions column's default "Actions" header is translated
- **[Bugfix]** Number and money column headers align right with their values in the daisyUI, Bootstrap 5 and Tabler themes
- **[Bugfix]** Malformed sort parameters in the URL (e.g. `?sort[id]=sideways`) no longer cause a server error; invalid entries are ignored
- **[Bugfix]** Per-page values from the URL that aren't one of `per_page_choices` fall back to the default per-page limit, instead of loading any number of rows
- **[Bugfix]** Array data tables no longer sort columns with direction `none` as descending
- **[Bugfix]** Doctrine ORM data tables with `GROUP BY` count total items correctly
- **[Bugfix]** Changing filters after sorting or paginating no longer keeps the previous filters applied
- **[Bugfix]** Exporting a date period column writes the start and end dates instead of an empty cell
- **[Bugfix]** Date periods built with a number of recurrences end at their last date instead of today's date
- **[Bugfix]** Exported dates use the same timezone as the table when `timezone` isn't set, including a timezone set in `twig.date.timezone`
- **[Bugfix]** Date, date-time and date period columns show a custom `formatter` result as it is instead of reading it as a date again
- **[Bugfix]** Text filters match `%`, `_` and `\` literally instead of as wildcards (contains, not contains, starts with, ends with)
- **[Bugfix]** Filter data without an operator uses the filter's default operator for the bound value, so `FiltrationData::fromArray(['name' => 'John'])` searches with "contains" instead of an exact match
- **[Bugfix]** Doctrine ORM filters with a dot in the name, like `category.name`, no longer cause a DQL syntax error
- **[Bugfix]** Date filter values and the start of a date range are sent to the database as dates without a time, so they match `DATE` columns on SQLite
- **[Bugfix]** Entity filters with "in" or "not in" and nothing selected no longer return an empty table or show an active filter chip
- **[Bugfix]** Entity filter chips with "in" or "not in" list every selected entity's label (e.g. "Laptops, Phones") instead of throwing an error
- **[Bugfix]** The deprecated Doctrine ORM `CallbackFilterType` runs its callback again instead of applying a plain equals comparison
- **[Bugfix]** Date range filters with only a start or only an end date no longer trigger an "Undefined array key" warning
- **[Bugfix]** Money columns apply the `divisor` option in exports too, not only in HTML
- **[Bugfix]** Collection columns export each entry the way its own column type does, so dates, money and booleans no longer crash or export raw values
- **[Bugfix]** Collection columns render `value_attr` and no longer print an empty separator after the last item
- **[Bugfix]** Tabler theme keeps your own attributes and classes on boolean values and checkbox headers
- **[Bugfix]** The "Personalize", "In", "Not in" and "Between" labels are translated in every bundled language
- **[Bugfix]** Boolean column exports write the "Yes"/"No" labels, translated, instead of `1` and an empty cell
- **[Bugfix]** Boolean columns with `value_translation_domain: false` show the label instead of "1"
- **[Bugfix]** Number, date and other non-text columns with a value translation domain no longer render an empty cell
- **[Bugfix]** HTML and icon columns apply `value_attr` in a `<span>` wrapper like other columns, and HTML columns translate their value when `value_translation_domain` is set
- **[Bugfix]** The PDF exporter applies the HTML exporter options (`images_root`, `embed_images`, `use_inline_css`, `generate_sheet_navigation_block`, `edit_html_callback`, `sheet_index` and the separators)
- **[Bugfix]** OpenSpout and PhpSpreadsheet exporters delete their temporary file when writing fails; the docs' export examples use `deleteFileAfterSend()`
- **[Bugfix]** Tailwind and daisyUI themes keep `filter_value_attr` and `filter_operator_attr` set by an extending theme; classes are added to the theme's classes and other attributes are kept
- **[Bugfix]** Link columns put `value_attr` only on the `<a>`, not again on the span inside it, so ids and classes aren't duplicated
- **[Bugfix]** daisyUI theme gives group header rows a light background, like the other themes
- **[Bugfix]** Tailwind theme renders one `data-testid="kreyu-action-bar"` element instead of two
- **[Bugfix]** Turbo no longer prefetches confirm links on hover, so the action's URL is requested only after the user confirms
- **[Bugfix]** With several checkbox columns, unchecking every row of one column removes its parameter from batch action URLs and its data attribute
- **[Bugfix]** The deprecated `kreyu_data_table_form_aware` block no longer breaks the state controller when the table has no URL query parameters
- **[Bugfix]** Bootstrap 5 and Tabler: the second confirmable item in a dropdown confirmed to the first item's URL
- **[Bugfix]** Bootstrap 5 and Tabler: dropdown buttons get a unique id per row, and the menu's `aria-labelledby` points to its button
- **[Bugfix]** Bootstrap 5 and Tabler: `attr.class` on modal actions, dropdown actions and dropdown items adds to the theme's classes instead of replacing or losing them
- **[Bugfix]** Bootstrap 5 and Tabler: row actions stay on one line
- **[Bugfix]** Bootstrap 5 and Tabler: header filter inputs keep a minimum width of 8rem, and date range filters no longer wrap
- **[Bugfix]** Bootstrap 5 and Tabler: confirmable form actions render a real button, so you can reach them with the keyboard
- **[Bugfix]** Bootstrap 5 and Tabler: modal action dialogs no longer reference a missing label element, and their "Loading" text is translated
- **[Bugfix]** Persistence no longer crashes for anonymous visitors: without a persistence subject, the table skips reading and saving persisted data and uses its defaults
- **[Bugfix]** Deprecation notices for `data_table_form_aware` name this bundle instead of `twig/twig`
- **[Bugfix]** Long-running workers without the profiler reset the data table profiler collector between requests, so it no longer keeps the previous request's table data
- **[Bugfix]** On Symfony 8.2+, the bundle registers its Stimulus controllers with AssetMapper. StimulusBundle threw "Could not find an asset mapper path that points to the personalization controller" before
- **[Bugfix]** Exporting a table without an exportable column throws a `LogicException` that names the table. It wrote a file of empty lines without a header before
- **[Bugfix]** Bootstrap 5, Tabler and daisyUI: header filter selects are wide enough for their options, such as the "contains" operator, in every locale
- **[Bugfix]** Bootstrap 5 and Tabler: the personalization lists and items have the same `data-testid` attributes as in the other themes
- **[Bugfix]** Entity filters match entities whose identifier is a `Uuid` or `Ulid`. The filter bound the identifier as text, so a binary identifier column matched no rows #208
- **[Bugfix]** Sorting Doctrine ORM tables no longer triggers the Doctrine ORM deprecation "Passing string as $order to addOrderBy() is deprecated" #260
- **[Bugfix]** Entity filters no longer trigger the Doctrine ORM deprecation "Class "Doctrine\ORM\Proxy\DefaultProxyClassNameResolver" is deprecated" on PHP 8.4+ with native lazy objects enabled
- **[Bugfix]** Submitting the filter form, the per-page select or the column group select keeps the page's other query parameters (`?tab=x`, other tables' state) and the table's sorting. The filter form kept only the page, per-page limit and column group before. The themes read the parameters from the new `data_table_url_query_parameters()` Twig function #243
- **[Bugfix]** Links and forms in built-in themes target the table's own Turbo frame, from the new `turbo_frame_id` view variable, instead of `_self`. Turbo's hover prefetch sent `Turbo-Frame: _self`, so `isRequestFromTurboFrame()` returned `false` and the server rendered the whole page #245
- **[Bugfix]** With the profiler on, a table runs its items and count queries once instead of twice #174
- **[Bugfix]** daisyUI and Tailwind: only the page scrolls vertically, the table scrolls only sideways. The table wrapper's `overflow-x-auto` also made it a vertical scroll container, so a tooltip in the last rows added a second scrollbar. Tooltips that reach past the table's bottom edge are now cut off there
- **[Bugfix]** Placeholders and titles of filter and search inputs are translated in their form's translation domain again. The data table theme's `attributes` block replaced Symfony's in filter forms and printed them as they were, so `form_options: { attr: { placeholder: 'search.placeholder' } }` showed the key

## Deprecations

- `FilterTypeExtensionInterface::apply()` is deprecated. The bundle never calls it; use a filter handler or the `PRE_HANDLE` / `POST_HANDLE` filter events.
- `setName()`, `setOptions()` and `setOption()` of the data table, action and exporter config builders now trigger the deprecation notice they've had in their docblocks since 0.14. Pass the name and the options when you create the builder instead.

# 0.17

## Breaking changes

### Type classes are now final

Built-in data table, column, filter, action and exporter types are now marked as "final".
This promotes the usage of `getParent()` method instead of PHP inheritance.

### Removed extension mechanisms

The extensions (not *type* extensions!) were a mechanisms copied from Symfony Form component.
Their main purpose was to provide a way to load type and type extension classes manually.
In most cases, that would be used only outside the framework, which is out of scope of this bundle.

Everything related with extensions is now completely removed.
Every type and type extension class defined in the container is now passed directly to the registry classes.

# 0.16

- **[Feature]** French translation (https://github.com/Kreyu/data-table-bundle/pull/53)
- **[Feature]** Doctrine ORM expression transformers with built-in `lower`, `upper` and `trim` options (https://github.com/Kreyu/data-table-bundle/issues/50)
- **[Feature]** Filter handler events
- **[Docs]** New documentation, written using [VitePress](https://vitepress.dev/)

# 0.15

- **[Feature]** Integration with AssetMapper (https://github.com/Kreyu/data-table-bundle/issues/42)

# 0.14

- **[Feature]** Data table events
- **[Feature]** Column `priority` option to allow setting order of columns
- **[Feature]** Column `visible` option to allow setting visibility of columns
- **[Feature]** Column `personalizable` option to allow excluding the column from personalization
- **[Feature]** More verbose filter type form-related options such as `form_type`, `operator_form_type`
- **[Feature]** Ability to set hydration mode of the Doctrine ORM proxy query
- **[Feature]** Data table builder's `setSearchHandler` method for easier search definition
- **[Feature]** The `CollectionColumnType` default separator changed `', '` (with space after comma) instead of `','`
- **[Feature]** Ability to create `ExportData` with exporter name string
- **[Feature]** Ability to provide property path in the `SortingColumnData`. The data table ensures valid property path is given (backwards compatible)
- **[Feature]** The Doctrine ORM `EntityFilterType` no longer requires `form_options.choice_value` option as the identifier field name will be retrieved from Doctrine class metadata by default
- **[Feature]** The `DateColumnType` that works exactly like `DateTimeColumnType`, but with date-only format by default
- **[Breaking change]** The data table type persistence subject options are removed in favor of subject provider options (see more)
- **[Breaking change]** Optimized exporting process - introduces breaking changes (see more)
- **[Breaking change]** The `DataTableBuilder` methods to add columns, filters, actions and exporters has changed definition - the `type` argument is now nullable to prepare for future implementation of type guessers
- **[Bugfix]** Fixed a bug in personalization form where changing the column visibility resulted in an exception
- **[Bugfix]** The `CollectionColumnType` now renders without spaces around separator
- **[Bugfix]** Default export data is now properly used within the export form 

Internally, the columns, filters and exporters are now utilizing the builder pattern similar to data tables.
Please note that this is a **breaking change** for applications using internal bundle classes!

For a list of all breaking changes and deprecations, see the [upgrade guide](../../../docs/upgrade-guide/0.14.md).

# 0.13

- **[Feature]** Batch actions ([see more](https://data-table-bundle.swroblewski.pl/features/actions/batch-actions/))
- **[Feature]** Improved DX with row actions ([see more](https://data-table-bundle.swroblewski.pl/features/actions/row-actions/))
- **[Feature]** Actions `visible` option ([see more](https://data-table-bundle.swroblewski.pl/reference/actions/types/action/#visible))
- **[Feature]** NumberColumnType with optional Intl integration ([see more](https://data-table-bundle.swroblewski.pl/reference/columns/types/number/))
- **[Feature]** MoneyColumnType with optional Intl integration ([see more](https://data-table-bundle.swroblewski.pl/reference/columns/types/money/))

Internally, the actions are now utilizing the builder pattern similar to data tables.
Please note that this is a **breaking change** for applications using internal bundle classes!
