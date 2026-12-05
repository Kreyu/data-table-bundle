# Unreleased

## Breaking changes

- **Requires Symfony: 6.4, 7.4, 8+**, **Twig 3.30+**, **Doctrine ORM 3.7+**, **OpenSpout 4.23+ or 5.2+**, **`symfony/twig-bridge` 6.4.16+** on Symfony 6.4
- **`AbstractOpenSpoutExporterType::getStyle()` returns `null` when no style is set**, this allows us to support OpenSpout on PHP 8.1 all the way to 8.6:
  ```diff
  -$fontSize = $this->getStyle($view, 'value_cell_style', $options)->getFontSize();
  +$fontSize = $this->getStyle($view, 'value_cell_style', $options)?->getFontSize();
  ```

### Major templating changes

Column values render from one Twig template per column type and the theme and template picking strategies have been streamlined, see [migrating custom themes](#migrating-custom-themes).

- Replaced the `block_prefix` column option with `template`, which takes the full template path:
  ```diff
   $builder->addColumn('weight', NumberColumnType::class, [
  -    'block_prefix' => 'weight',
  +    'template' => 'data_table/column/weight.html.twig',
   ]);
  ```

- Out of the box themes for daisyUI 5, Tailwind 4, Bootstrap 5 and Tabler, rendering/supporting all features bundle offers
- Custom themes go in `templates/data_table/theme/<theme>.html.twig`, their column templates in `templates/data_table/theme/<theme>/column/<column>.html.twig`, see the bundle's template directory structure. Bundle theme paths use `theme/` instead of `themes/`
- **Theme blocks lost their `kreyu_data_table_` prefix**, see [migrating custom themes](#migrating-custom-themes)
- **`data_table_form_aware()`, `DataTableRendererInterface::renderDataTableFormAware()` and the `kreyu_data_table_form_aware` block are removed** as they caused invalid HTML and broken tables and forms. Render your forms alongside the data table and link the fields with the native `form` attribute - [form fields in cells](https://data-table-bundle.swroblewski.pl/docs/components/columns#form-fields-in-cells):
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

- **`data_table()` now renders the filter, personalization and export forms**, so drop your `data_table_filters_form()`, `data_table_personalization_form()` and `data_table_export_form()` calls next to it, or they show twice. You are expected to stylize and re-position things using the new templating system:
  ```diff
   {{ data_table(products) }}
  -{{ data_table_filters_form(products.vars.filtration_form) }}
  -{{ data_table_personalization_form(products.vars.personalization_form) }}
  -{{ data_table_export_form(products.vars.export_form) }}
  ```

- **`defaults.themes` is now empty by default** - set `defaults.theme` to your theme of choice, either built-in, or custom you create yourself. It defaults to `base`, which every table includes, see [migrating custom themes](#migrating-custom-themes)
- **The `bootstrap-modal` Stimulus controller is deprecated and the per-page select (`select_form` block) submits through the `state` controller** - modals, confirmations and the filters dialog use the native `<dialog>` element through the new `dialog` controller. Enable both in `assets/controllers.json`. Encore apps that install the bundle's assets from `file:vendor/kreyu/data-table-bundle/assets` reinstall the package (`npm install --force` or `yarn install --force`):
  ```diff
   "@kreyu/data-table-bundle": {
  +    "dialog": {
  +        "enabled": true
  +    },
       "state": {
  -        "enabled": false
  +        "enabled": true
       },
  ```

- **Rendering moved from `DataTableExtension` to `DataTableRendererInterface`**:
  ```diff
  -public function __construct(private DataTableExtension $extension) {}
  +public function __construct(private DataTableRendererInterface $renderer) {}

  -$html = $this->extension->renderDataTable($twig, $view);
  +$html = $this->renderer->renderDataTable($twig, $view);
  ```

- **Theme markup changed**, update CSS that targets it:
  - every theme: search button after the search input (override `action_search_submit` with an empty block to remove it), small controls (`btn-sm`, `form-control-sm`, `input-sm`, `pagination-sm`, 32 px in Tailwind; set an action's `attr` class for the old size), action buttons that don't wrap their label, actions columns right-aligned, header included
  - `base`: dropdown actions render as `<details>` with a `<summary>`, `async_placeholder` progress bar has no inline `style`
  - Bootstrap 5 and Tabler: search input in an `input-group`, with `action_search_attr`; no `card-actions` toolbar wrapper; `.pagination` on the page links' wrapper instead of the footer row; filter rows `col-12 col-md-6` in a `row g-3`, without `mb-3`
  - daisyUI and Tailwind: `not-prose` on the root, daisyUI's also sets `text-base-content` and `leading-normal`, which compete with a `root_attr` class; filters in a two-column grid; Tailwind root without `overflow-hidden`, so content you add to the root rounds its own corners
- **Bootstrap 5 and Tabler modal actions render `.modal-dialog` and `.modal-content` themselves**:
  ```diff
  -<div class="modal-dialog">
  -    <div class="modal-content">
           <div class="modal-header">…</div>
           <div class="modal-body">…</div>
  -    </div>
  -</div>
  ```

- **The filter form moved from an inline panel into a modal `<dialog>`** opened by a **Filters** toolbar button, for customization see [migrating custom themes](#migrating-custom-themes). The goal for this refactor was to prevent excessive page layout shifts on large filters, and to ease out custom advanced filter themes and layouts. Tests open it through `kreyu-filters-button`:
  ```diff
  -await page.getByTestId('kreyu-filters').locator('summary').click();
  +await page.getByTestId('kreyu-filters-button').click();
  +await expect(page.getByTestId('kreyu-filters-dialog')).toBeVisible();
  ```

- **Tabler adds `btn-icon` only to actions with `icon_only`** - set the option and give the action a label, which becomes its `title`:
  ```diff
   $builder->addRowAction('edit', ButtonActionType::class, [
  -    'label' => false,
  +    'label' => 'Edit',
       'icon' => 'pencil',
  +    'icon_only' => true,
   ]);
  ```

### PHP API

- **Registries create types on demand** - invalid types and type extensions throw when the type is requested, not when the registry is built. Registries built by hand, like in tests, now look like this:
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

- **New interface methods**:
  - `DataTableInterface`: `setColumnVisibilityGroup()`, `getColumnVisibilityGroup()`, `isDeferred()`, `getTurboFrameId(): string`, `setFiltrationForm(?FormInterface $filtrationForm): static`, `getFiltrationForm(): ?FormInterface`
  - `DataTableConfigInterface`: `getPaginationFactory()`, `getColumnVisibilityGroups()`, `getColumnVisibilityGroupParameterName()`, `getGroupBy()`, `isAsync()`, `getAsyncLoading()`, `getFormThemes()`, `getKeyset(): bool|array`, `isKeysetWithoutCount(): bool`, `getCursorParameterName(): string`, `getLabelStrategy(): LabelStrategyInterface`
  - `DataTableConfigBuilderInterface`: `setPaginationFactory()`, `setColumnVisibilityGroups()`, `setGroupBy()`, `setAsync()`, `setAsyncLoading()`, `setParameterNames()`, `setFormThemes()`, `setKeyset(bool|array $keyset): static`, `setKeysetWithoutCount(bool $keysetWithoutCount): static`, `setLabelStrategy(?LabelStrategyInterface $labelStrategy): static`
  - `ResultSetInterface`: `getNextCursor(): ?string`, `getPreviousCursor(): ?string`, `hasNextPage(): ?bool` (`null` = derive it from the total), `getBatches(): iterable` (the items grouped by the query that fetched them; return `[$this->getIterator()]` for one page)
  - `PaginationInterface`: `getNextPageCursor(): ?string`, `getPreviousPageCursor(): ?string`
  - `PaginatorFactoryInterface`: `createCursorPaginator(QueryBuilder $queryBuilder, Query $query, int $limit, array $hints = []): CursorPaginator`
  - `DoctrineOrmResultSetFactoryInterface`: `createFromCursorPage(CursorPage $page, bool $withCount): ResultSet`, `createFromCursorBatches(CursorPaginator $paginator, Query $query, CursorPage $firstBatch): ResultSet`
  - `DataTableTypeInterface` and `ResolvedDataTableTypeInterface`: `createDefaultQuery()`
  - `DataTableTypeExtensionInterface`: `buildExportView()`
  - `ResolvedExporterTypeInterface`: `export()`
  - `DataTableDataCollectorInterface`: `collectColumnTemplate()`, `collectColumnTemplateWarning()`, `getColumnTemplateWarningCount()`
- **`getOption('async_loading')` now returns `AsyncLoading` enum**:
  ```diff
  -if ($config->getOption('async_loading') === 'lazy') {
  +if ($config->getOption('async_loading') === AsyncLoading::Lazy) {
  ```

- **If your application aliases `PersistenceSubjectProviderInterface`, that alias becomes the default subject provider** of every feature. The `kreyu_data_table.filtration.persistence.adapter` and `kreyu_data_table.personalization.persistence.adapter` tags are removed; nothing reads them
- **`DataTableInterface::createFiltrationFormBuilder()` takes no arguments, and `FiltrationDataType` has no `data_table_view` option** - custom `DataTableInterface` implementations drop the parameter too:
  ```diff
  -$dataTable->createFiltrationFormBuilder($view);
  +$dataTable->createFiltrationFormBuilder();
  ```

- **Filter views need the filter attached to a data table** - `FilterType` reads the table's label strategy, so `$filter->createView()` on a filter without a table now throws. Use `FilterTypeTestCase::createFilter()` and `createNamedFilter()`
- **`ValueRowView::$data` and `ColumnValueView::getRowData()` have lost their native types** - this was done to support PHP generics for static analyzers and IDE suggestions. Drop the type:
  ```diff
   class MyValueRowView extends ValueRowView
   {
  -    public mixed $data;
  +    public $data;
   }
  ```

- **Boolean columns render `null` as an empty cell** instead of the `label_false` text, the same as their exports and every other column type
- **`MoneyColumnType` extends `NumberColumnType`** through `getParent()`, so `NumberColumnType` type extensions now apply to money columns too
- **`header_translation_domain`, `value_translation_domain`, the action `translation_domain` and the date column `timezone` option reject `true`**, remove it:
  ```diff
   $builder->addColumn('name', TextColumnType::class, [
  -    'value_translation_domain' => true,
   ]);
  ```

- **`MakeDataTable` is now `final` and takes MakerBundle's `DoctrineHelper` as a constructor argument** - copy it instead of extending it
- **`DropdownActionType`, `LinkDropdownItemActionType` and `StringUtil` are now `final`**, like the other built-in types - return the type from `getParent()` instead of extending it:
  ```diff
  -final class MyDropdownActionType extends DropdownActionType
  +final class MyDropdownActionType extends AbstractActionType
   {
  +    public function getParent(): ?string
  +    {
  +        return DropdownActionType::class;
  +    }
   }
  ```


### Doctrine ORM

- **`PaginatorFactoryInterface::create()` and `DoctrineOrmResultSetFactoryInterface::create()` gained new query parameter and use `OffsetPaginator`**:
  ```diff
  -public function create(QueryBuilder $queryBuilder, array $hints = []): Paginator
  +public function create(QueryBuilder $queryBuilder, Query $query, array $hints = []): OffsetPaginator

  -public function create(Paginator $paginator, int $batchSize = 5000): ResultSet
  +public function create(OffsetPaginator $paginator, Query $query, int $batchSize = 5000, bool $withCount = true): ResultSet
  ```

- **Doctrine ORM LIKE comparisons get a `LikePattern` object as their right side** - it adds `ESCAPE` clause. Transformers extending `AbstractComparisonExpressionTransformer` work unchanged. Custom transformers that wrap `getRightExpr()` themselves must transform `LikePattern::getPattern()` and wrap the result in a new `LikePattern`:
  ```diff
   $right = $expression->getRightExpr();
  -$right = $expr->lower($right);
  +$right = $right instanceof LikePattern
  +    ? new LikePattern($expr->lower($right->getPattern()))
  +    : $expr->lower($right);
  ```

### Exports

- **`ExporterTypeInterface::export()` returns `?ExportFile`** - `null` hands the export to the parent type. Export through the exporter, which asks the parent types:
  ```diff
  -$file = $exporter->getConfig()->getType()->getInnerType()->export($view, $exporter, $filename, $options);
  +$file = $exporter->export($view, $filename);
  ```

- **Exports write values that start with `=` as plain text**, set `pre_calculate_formulas` to `true` to export formulas again:
  ```diff
   $builder->addExporter('xlsx', XlsxExporterType::class, [
  +    'pre_calculate_formulas' => true,
   ]);
  ```

- **`ExportData::fromArray()` exports all pages by default**, like `new ExportData()`. It exported the current page before. To keep that:
  ```diff
   ExportData::fromArray([
       'exporter' => 'xlsx',
  +    'strategy' => ExportStrategy::IncludeCurrentPage,
   ]);
  ```

- **Number and money columns export numeric strings as numbers**, and PhpSpreadsheet exporter options `decimal_separator` and `thousands_separator` default to `null`, PhpSpreadsheet's locale value, and apply to that export only; before, one export's separators became the default for later exports
- **`ExporterTypeTestCase::createDataTableView()` keys row children `column_0`, `column_1`, …** instead of `0`, `1`, …:
  ```diff
  -$cell = $view->valueRows[0]->children[0];
  +$cell = $view->valueRows[0]->children['column_0'];
  ```

### Filters, sorting and pagination

- **`NumericFilterType` offers greater than, greater than or equal, less than and less than or equal** instead of contains, not contains, starts with and ends with. Tables that set one of the removed operators must change it:
  ```diff
   $builder->addFilter('price', NumericFilterType::class, [
  -    'default_operator' => Operator::Contains,
  +    'default_operator' => Operator::Equals,
   ]);
  ```

- **Date-time filter chip shows no seconds** unless `form_options.with_seconds` is `true`, and **date range filter chips use the translation keys `From %date%` and `Until %date%`** instead of `After %date%` and `Before %date%`, because both dates are included. Rename the keys if your app overrides them, `translations/KreyuDataTable.en.yaml`:
  ```diff
  -After %date%: since %date%
  -Before %date%: up to %date%
  +From %date%: since %date%
  +Until %date%: up to %date%
  ```

- **Dotted filter names use `:` in URLs instead of `__`** - `filter_products[author.name]` is now sent as `filter_products[author:name]` instead of `filter_products[author__name]`, bookmarked URLs with the old key no longer apply that filter. **Bundle URLs drop their `cursor_<name>`, `_kreyu_hash` and `_kreyu_expiration` query parameters** - rename your own parameters with those names
- **Filter form keeps the current page with `should_reset_to_first_page: false`, and keeps the sorting**
- **`ArrayProxyQuery` with an explicit total item count treats the data as the current page** and doesn't slice it. Sorting sorts that page only. If you pass every row, drop the count:
  ```diff
  -$query = new ArrayProxyQuery($products, count($products));
  +$query = new ArrayProxyQuery($products);
  ```

- **`PaginationInterface::getTotalItemCount()` and `getPageCount()` now return `?int`**, since tables with `keyset_without_count` don't count the total items for faster pagination. **`PaginationContext::$totalItemCount` is `?int`, and the context has `nextPageCursor`, `previousPageCursor` and `hasNextPage`**, custom implementations need new params:
  ```diff
  -public function getTotalItemCount(): int
  +public function getTotalItemCount(): ?int

  -public function getPageCount(): int
  +public function getPageCount(): ?int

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

- **The `Kreyu\Bundle\DataTableBundle\Sorting\Direction` and `SortDirection` enums are removed** - use strings, PHP 8.6's `\SortDirection` (polyfilled below 8.6) or Doctrine's `Order`. **`SortingColumnData::setDirection()` takes `mixed`**, and **`getDirection()` returns `?\SortDirection`** instead of `'asc'`, `'desc'` or `'none'`; `null` means the column isn't sorted. Compare against the enum, or call the new `getDirectionValue()` for the string representation:
  ```diff
  -new SortingColumnData('id', Direction::DESC->value);
  +new SortingColumnData('id', \SortDirection::Descending);

  -public function setDirection(string $direction): void
  +public function setDirection(mixed $direction): void

  -if ($sortingColumnData->getDirection() === 'desc') {
  +if ($sortingColumnData->getDirection() === \SortDirection::Descending) {

  -$parameters[$name] = $sortingColumnData->getDirection();
  +$parameters[$name] = $sortingColumnData->getDirectionValue();
  ```

### Actions

- **`FormActionType` throws when `csrf_token_id` is set and `method` is `GET`**, remove the method override, `POST` method is auto used when csrf token is set:
  ```diff
   $builder->addRowAction('delete', FormActionType::class, [
  -    'method' => 'GET',
       'csrf_token_id' => 'delete_product',
   ]);
  ```

- **Batch actions write the selected ids to `data-<identifier>` with hyphens** - `identifier_name: product_id` gives `data-product-id`, not `data-product_id`. Scripts that read `dataset.product_id` must now use `dataset.productId`:
  ```diff
  -const ids = JSON.parse(link.dataset.product_id);
  +const ids = JSON.parse(link.dataset.productId);
  ```

- **`ActionsColumnType` no longer requires passing in `ActionFactoryInterface`**, its action `type_options` now accept arrays only, and actions in its `actions` option are now row actions, so their ids and test ids contain `--row-action--` instead of `--global-action--`:
  ```diff
  -new ActionsColumnType($actionFactory),
  +new ActionsColumnType(),

  -page.getByTestId('kreyu-products--global-action--delete--3--confirmation-trigger')
  +page.getByTestId('kreyu-products--row-action--delete--3--confirmation-trigger')
  ```

## Migrating custom themes

As said before, templating has been completely rewritten. We apologize for this drastic step, but with this we should have easier and less confusing theming for the time being. This also opens up possible integration for Live Components in the future.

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
2. List the blocks your themes define (bash):
   ```bash
   grep -rhoE '\{%-? *block [a-z0-9_]+' templates/ | awk '{print $NF}' | sort -u
   ```
3. Rename or replace each one listed under "Renamed and removed blocks" below. *Data tables ignore the old blocks without an error, so their markup disappears.* Blocks that call `parent()` keep working after the rename. `kreyu_data_table_action` and form theme blocks such as `kreyu_data_table_filter_data_row` keep their names
4. Optionally replace `block('…', theme)` with `block('…')`, so the call picks up the block from every theme the table lists
5. Clear Twig cache: `bin/console cache:clear` *(shouldn't be required in dev)*
6. Check blocks you override against "Changed variables and markup" below. For CSS that targets theme markup, see the markup changes under [Breaking changes](#breaking-changes).

Renamed blocks keep their markup - `templates/data_table/theme/acme.html.twig`:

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

Button and dropdown item actions render `action_link_control` in `base` theme, render the link instead of calling `parent()`:

```diff
 {% block action_button_control %}
     {% set attr = attr|merge({ class: 'btn' }) %}
-    {{ parent() }}
+    {{ block('action_link_control') }}
 {% endblock %}
```

Columns render from one template per column type, not from theme blocks. Move each column block of your theme into your theme's copy of the column's template. `column_header`, `column_header_label` and `column_header_filter` are still theme blocks

**Bundle finds your theme's copies by path**, so move your theme to `templates/data_table/theme/<name>.html.twig`.

`config/packages/kreyu_data_table.yaml`:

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

Your copy keeps the built-in template's file name. `extends '@KreyuDataTable/column/number.html.twig'` renders the next copy in the table's themes, such as Bootstrap 5's, or the plain template if no theme has one. For your own column types, drop the `column_<prefix>_value` block, move it into the `value` block of `templates/data_table/column/<prefix>.html.twig`, and set the type's `template` option to that path.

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

- **[Feature]** Keyset pagination for Doctrine ORM tables with `keyset` option: previous and next links carry a signed cursor (`cursor_<name>`, renamed with `parameter_names.cursor`) and seek with `WHERE` instead of `OFFSET`. `keyset_without_count` also skips the `COUNT` query and shows "Showing 26 - 50" with first, previous and next links. New translation key `Showing %current_page_first_item_index% - %current_page_last_item_index%`; new view variables `cursor_parameter_name`, `next_page_cursor` and `previous_page_cursor` #175. Replaceable pagination factory (`PaginationFactoryInterface`) and `page_visible_range` option (https://github.com/Kreyu/data-table-bundle/issues/219)
- **[Feature]** Typed rows: write `@extends AbstractDataTableType<Product>` on type, and PhpStorm, PHPStan, Psalm and Mago know the rows are `Product` in the builder, the query, the result set, event listeners, `getItems()`, the row views and the data table returned by `createDataTable()`. `make:data-table` adds the line when given an entity
- **[Feature]** Symfony 8, PHP 8.5, PHP 8.6, Doctrine ORM 3.8, OpenSpout 5 support
- **[Feature]** Header filters: set column's `filter` and `filter_options` options to render a filter in its header (https://github.com/Kreyu/data-table-bundle/pull/239). They apply without a submit button: selects, checkboxes and radios on change, text and date fields on Enter. Choosing operator doesn't auto submit
- **[Feature]** Filters dialog: every theme shows the filter form in a native modal `<dialog>`, opened by a **Filters** toolbar button with the count of active dialog filters. Two columns of filters, **Clear all filters** and **Filter** in a footer; Esc and a backdrop click close it. New view variables `active_non_search_filter_count`, `has_active_non_search_filters` and `has_invalid_non_search_filters`, `toolbar_dialog` variables `dialog_badge`, `dialog_open` and `dialog_size`, `open` value on the `dialog` Stimulus controller, `Filters` translation key and `FiltrationData::hasActiveFiltersExcept()`. Date filter chips are formatted in current locale
- **[Feature]** Column visibility groups: `column_visibility_groups` option on data tables and columns (https://github.com/Kreyu/data-table-bundle/pull/241)
- **[Feature]** Row grouping with the data table `group_by` option (https://github.com/Kreyu/data-table-bundle/pull/257). Group headers show enums and translatable values through the `group_label` variable, and dates in the locale's format (`group_label_has_time` adds the time). Locales other than English need `intl` extension. Each group ends with a `group_footer` row, rendered by new `table_body_row_group_footer` block (empty in built-in themes). Group header and footer rows get the group's rows on the current page in `group_rows` variable, for page totals in Twig; totals over the whole result come from table's query in your type's `buildView()`, see the grouping docs #256
- **[Feature]** Data table types can provide their own query with `createDefaultQuery()` (https://github.com/Kreyu/data-table-bundle/pull/252)
- **[Feature]** Deferred data table loading through lazy Turbo frames, with `async` and `async_loading` options, the `AsyncLoading` enum and `isAsync()` / `getAsyncLoading()` on config (https://github.com/Kreyu/data-table-bundle/pull/240)
- **[Feature]** Column templates: one Twig template per column type, extended with `{% extends %}` and `{{ parent() }}`, set with the column `template` option as a full path, like `'template' => 'data_table/column/weight.html.twig'`. Your templates go in `templates/data_table/column/`, subdirectories included; other paths fail when column is built, with "Move it to …" naming the right path. Column on theme `bootstrap_5` renders `templates/data_table/theme/bootstrap_5/column/<file>` if it exists, then, for built-in templates, `@KreyuDataTable/theme/bootstrap_5/column/<file>`, then the template itself; themes your theme extends are searched too. `kreyu_data_table.template_directory` (default `data_table`, relative to Twig's default path) sets the `templates/data_table/` directory. Missing column templates fail with "Looked in: …", listing every path tried. `{% extends '@KreyuDataTable/column/number.html.twig' %}` and `{% embed %}` render the `number.html.twig` of table's theme, such as Bootstrap 5's copy; to change built-in column template in every theme, override it in `templates/bundles/KreyuDataTableBundle/column/number.html.twig`. Column templates can define `label` block to change what sits inside the header cell next to the sort link and header filter. The profiler shows each column's template and paths it looked in and warns about column templates extending another theme's copy, with the count in the toolbar. See [theming](https://data-table-bundle.swroblewski.pl/docs/features/theming)
- **[Feature]** Themes: `defaults.theme` selects a shipped theme with one value (`base`, `bootstrap_5`, `tabler`, the new daisyUI 5 `daisyui` and Tailwind CSS 4 `tailwind`) or your own, `theme: acme` uses `templates/data_table/theme/acme.html.twig` and fails the container build if the file is missing. `defaults.icons` selects its icon theme; new `icons_none.html.twig` renders no icons. Every table's theme list starts with `base` when it's missing, also after `{% data_table_theme … only %}`, so your theme needs `extends` only to call `parent()`. daisyUI and Tailwind tables keep their look inside a Tailwind Typography `prose` element
- **[Feature]** Theme hooks: `root_attr`, `cell_attr`, `value_cell_attr`, `active_filters_attr`, `disabled_attr`; native `<dialog>` modals and confirmations with attribute hooks for the modal, its box, title, description, close and cancel buttons; search button after the search input (`action_search_submit` and `action_search_submit_icon` blocks, `action_search_submit_attr` variable). `base` theme splits its action bar into blocks that other themes restyle with `{{ parent() }}` and `*_attr` variables: `action_bar_header`, `action_bar_title`, `action_bar_toolbar`, `toolbar_dialog_content`, `export_form_fields`, `export_form_submit`, `personalization_form_column_list`, `personalization_form_column_list_items`
- **[Feature]** `data-testid` on the search input (`kreyu-search-input`), the search button (`kreyu-search-submit`) and the button that opens a confirmation (`kreyu-[identifier]--confirmation-trigger`). Every test id the bundle renders starts with `kreyu-`
- **[Feature]** Exports: exporter types without their own `export()` use their parent type's export, `DataTableEvents::POST_EXPORT` changes or replaces the exported file, and type extensions change the export view with `buildExportView()`. `DataTableEvents::PRE_BATCH` and `POST_BATCH` events around each page or batch of rows, in every data source: `DataTableBatchEvent::getItems()` returns batch's items, so listener can clear or detach Doctrine entities between export batches. `ResultSet` takes the batches in new `batches` argument. Batched Doctrine results don't keep finished batch, so memory stays flat when the listener clears entity manager #186
- **[Feature]** Extension points: decorate or alias `DataTableRendererInterface` and `ColumnTemplateResolverInterface`; `ChainPersistenceClearer` clears through every service tagged `kreyu_data_table.persistence.clearer`; service aliases for `RequestHandlerInterface` and `PersistenceSubjectProviderInterface`; Doctrine ORM paginator factory, alias resolver, result set factory, expression factory and parameter factory are services with interface aliases, filter handler is `kreyu_data_table.doctrine_orm.filter.handler`; `HttpFoundationRequestHandler` steps are now `protected`
- **[Feature]** Custom query parameter names with the `parameter_names` option and `defaults.parameter_names`. Invalid or duplicate names throw when config is built
- **[Feature]** Options on every action type: `disabled` and `disabled_reason` render new `action_disabled_control` block, a button that does nothing, in the action's style, with the reason as a tooltip (`title` in base, Bootstrap tooltip in Bootstrap 5 and Tabler, daisyUI `tooltip`, an anchored tooltip in Tailwind), reachable with keyboard. `icon_only` shows only the icon, with the label as `title` and as visually hidden text (`sr-only` in daisyUI and Tailwind, `visually-hidden` in Bootstrap 5 and Tabler, a plain `<span>` in base, styled through new `icon_only_label_attr` theme variable); built-in themes render the button square (`btn-square` in daisyUI, `size-8` in Tailwind, `btn-icon` in Tabler), actions without an icon ignore it. New `identifier` view variable
- **[Feature]** `route` and `route_params` options on `LinkActionType`, `ButtonActionType` and `FormActionType`, as on `ModalActionType`; row actions take closures. `href` (or `action`) and `route` together throw a `LogicException`, on `ModalActionType` too. `href` and `action` default to `null` and still render `#` #160. `FormActionType` `csrf_token_id` option, `ModalActionType` `size` option (`sm`, `lg`, `xl` or `full`, mapped to each theme's modal widths; long content scrolls inside the modal). Row action closures get the table's query parameters (filters, sorting, page, items per page, column visibility group) as a second argument, so links bring the user back to the same table state #188
- **[Feature]** `form_themes` data table option and `defaults.form_themes` config apply after the data table theme in every form of the table, so you can replace a filter widget, such as `kreyu_data_table_date_range_widget`, without a data table theme
- **[Feature]** Sort directions accept PHP's `\SortDirection` and Doctrine's `Order` enums besides `'asc'`, `'desc'` and `'none'` in any case: in `SortingColumnData`, `setDirection()`, `SortingColumnData::fromArray()` and `SortingData::fromArray()`
- **[Feature]** Personalization supports dotted column names (`author.name`)
- **[Feature]** Row details: the data table `row_details` option adds a hidden details row under each row, rendered from `template_path` and `template_vars`, or loaded from `url` into a lazy Turbo frame on first open. New `RowDetailsActionType` row action opens and closes it, with `aria-expanded` and `aria-controls`. New `table_body_row_details` block, `row_details` value row variable, `table_body_row_details_attr` theme variable, `Details` translation key and `row-details` Stimulus controller; enable it in `assets/controllers.json` #21
- **[Feature]** Label strategies: `label_strategy` data table option and `defaults.label_strategy` config set how column, filter and action names become default labels, for example `firstName` → `data_table.column.first_name` translation keys. Implement `LabelStrategyInterface::getLabel(string $name, LabelContext $context)`; `LabelContext` says whether the label is for a column, filter or action. `SentenceLabelStrategy` (`firstName` → `First name`) stays the default #161
- **[Feature]** `make:data-table` takes an optional entity (`make:data-table ProductDataTableType Product`, or asked interactively) and generates a sortable column for each field with a getter or public property, a Doctrine ORM filter for text, number, boolean and date fields, and default pagination. It lists the fields to add by hand (associations, enum filters, other types) and prints a controller snippet #41

## Bugfixes

- **[Bugfix]** Invalid filter values show their validation errors in the filter form, which keeps the typed values and opens the filters dialog #92
- **[Bugfix]** Dotted filter names (`author.name`) work in sort, pagination and clear filter links, in the filtration view and in Doctrine ORM filters, which threw a DQL syntax error
- **[Bugfix]** URL state: sort and pagination links keep the search term; submitting the filter form, the per-page select or the column group select keeps the page's other query parameters (`?tab=x`, other tables' state) and the table's sorting, read from new `data_table_url_query_parameters()` Twig function #243; changing filters after sorting or paginating no longer keeps the previous filters applied
- **[Bugfix]** Invalid URL values: page and per-page values of `0` or less fall back to `1` (`perPage=0` loaded every row), per-page values outside `per_page_choices` fall back to the default limit, malformed sort parameters (`?sort[id]=sideways`) are ignored instead of causing a server error
- **[Bugfix]** Array data keeps its pagination when sorted after paginating, `ArrayProxyQuery` with an explicit total item count shows pages after the first, and direction `none` no longer sorts descending
- **[Bugfix]** Doctrine ORM: queries selecting a function expression no longer throw when resolving aliases, tables with `GROUP BY` count total items correctly, date filter values and the start of a date range are sent as dates without a time (they match `DATE` columns on SQLite), the deprecated `CallbackFilterType` runs its callback again, sorting no longer triggers the deprecation "Passing string as $order to addOrderBy() is deprecated" #260, and keyset pagination with an invalid cursor loads the requested page instead of page 1's rows under page N's number
- **[Bugfix]** Entity filters: match entities whose identifier is a `Uuid` or `Ulid` #208; "in" or "not in" with nothing selected no longer returns an empty table or shows an active filter chip; their chips list every selected entity's label (e.g. "Laptops, Phones") instead of throwing; no Doctrine ORM deprecation "Class "Doctrine\ORM\Proxy\DefaultProxyClassNameResolver" is deprecated" on PHP 8.4+ with native lazy objects
- **[Bugfix]** Filters: text filters match `%`, `_` and `\` literally (contains, not contains, starts with, ends with); filter data without an operator uses the filter's default operator, so `FiltrationData::fromArray(['name' => 'John'])` searches with "contains"; `FiltrationData::fromArray()` reads `['value' => …, 'operator' => …]` as filter data; date range filters with only a start or an end date no longer trigger an "Undefined array key" warning
- **[Bugfix]** Exports: exporters get the exported copy of the table from `getDataTable()`, and exporting no longer changes the table's default `ExportData`; PDF exports end in `.pdf` instead of `.dompdf`, `.mpdf` or `.tcpdf` and apply the HTML exporter options (`images_root`, `embed_images`, `use_inline_css`, `generate_sheet_navigation_block`, `edit_html_callback`, `sheet_index` and the separators); PhpSpreadsheet CSV, XLS, ODS and HTML exports no longer end with an empty row; OpenSpout ODS exports no longer break on a value that starts with `=`; OpenSpout `value_row_style` callable receives the value row instead of the header row; OpenSpout and PhpSpreadsheet exporters delete their temporary file when writing fails; exporting a table without an exportable column throws a `LogicException` naming the table instead of writing empty lines; `ExporterTypeTestCase::createDataTableView()` builds views the exporters can read
- **[Bugfix]** Exported values: date period columns write the start and end dates, dates use the table's timezone when `timezone` isn't set (including `twig.date.timezone`), money columns apply `divisor`, collection columns export each entry the way its own column type does, boolean columns write the translated "Yes"/"No" labels instead of `1` and an empty cell
- **[Bugfix]** Column rendering: money columns with a `divisor` render an empty value as empty instead of `0`; date periods built with a number of recurrences end at their last date; date, date-time and date period columns show a custom `formatter` result as it is; boolean columns with `value_translation_domain: false` show the label instead of "1"; number, date and other non-text columns with a value translation domain no longer render an empty cell; `header_translation_parameters: null` no longer breaks the header; HTML and icon columns apply `value_attr` in a `<span>` wrapper and HTML columns translate their value when `value_translation_domain` is set; link columns put `value_attr` only on the `<a>`; collection columns render `value_attr` and print no separator after the last item
- **[Bugfix]** Translations: "Personalize", "In", "Not in" and "Between" are translated in every bundled language, the actions column's default "Actions" header is translated, row checkboxes are labeled "Select row" instead of "Select all checkbox", placeholders and titles of filter and search inputs are translated in their form's translation domain again
- **[Bugfix]** Actions: confirmations on dropdown item actions are no longer ignored; `null` confirmation types no longer break the Bootstrap 5 theme; Turbo no longer prefetches confirm links on hover, so the action's URL is requested only after the user confirms; `ActionsColumnType` uses the data table's `action_factory`; a closure in any option of a non-row action throws a `LogicException` naming the option, instead of failing in `strtoupper()` or reaching the template
- **[Bugfix]** Batch actions: actions passed to `addBatchAction()` or `addRowAction()` as builders get the batch or row context instead of keeping the global one, so batch actions get the selected rows; batch modal actions send the selected rows (https://github.com/Kreyu/data-table-bundle/issues/229, https://github.com/Kreyu/data-table-bundle/pull/244); batch elements without an `href`, such as form actions, no longer get `href="…/null?…"`; with several checkbox columns, unchecking every row of one column removes its parameter from batch action URLs and its data attribute
- **[Bugfix]** Turbo: dialogs no longer stay open after navigating back; links and forms in built-in themes target the table's own Turbo frame from new `turbo_frame_id` view variable instead of `_self`, so `isRequestFromTurboFrame()` works and the server no longer renders the whole page #245
- **[Bugfix]** Twig: `themes` passed to a render function applies to that call only, later renders of the view use its own themes again; `data_table_filters_form()`, `data_table_personalization_form()` and `data_table_export_form()` pass `variables` to their block, e.g. `{ should_reset_to_first_page: false }`; `createPersonalizationFormBuilder()` throws its own exception when no personalization form factory is set, as `getPersonalizationFormFactory()` returns `null` like its interface says
- **[Bugfix]** Bootstrap 5 and Tabler: `column_header` keeps your `label_attr` and `active_attr`, adding the theme's classes to yours; the second confirmable item in a dropdown no longer confirms to the first item's URL; dropdown buttons get a unique id per row, and the menu's `aria-labelledby` points to its button; `attr.class` on modal actions, dropdown actions and dropdown items adds to the theme's classes; row actions stay on one line; header filter inputs keep a minimum width of 8rem and date range filters no longer wrap; confirmable form actions render a real button, reachable with keyboard; modal action dialogs no longer reference a missing label element and translate their "Loading" text; `disabled_attr` applies to disabled pagination links; personalization lists and items have the same `data-testid` attributes as other themes; headers with filters are top-aligned in Bootstrap 5 (`has_header_filters` view variable kept); Tabler keeps `table_attr` set by your theme and your attributes and classes on boolean values and checkbox headers
- **[Bugfix]** Bootstrap 5, Tabler and daisyUI: number and money column headers align right with their values; header filter selects are wide enough for their options, such as "contains", in every locale
- **[Bugfix]** daisyUI and Tailwind: daisyUI shows the column visibility group selector and styles header filters; both keep `filter_value_attr` and `filter_operator_attr` set by an extending theme, adding classes to the theme's classes; Tailwind renders one `data-testid="kreyu-action-bar"` element instead of two; only the page scrolls vertically and the table scrolls only sideways, so tooltips that reach past the table's bottom edge are cut off there
- **[Bugfix]** Row grouping by a date or an enum no longer throws, and daisyUI gives group header rows a light background, like the other themes
- **[Bugfix]** Profiler: the panel no longer fails on dropdown child actions; with the profiler on, a table runs its items and count queries once instead of twice #174; long-running workers without the profiler reset the collector between requests
- **[Bugfix]** Bundle setup: boots without DoctrineBundle; resolved type factory service aliases point to existing services; the deprecated root-level `themes` config is moved to `defaults.themes` again; pagination and sorting cache adapters no longer carry the personalization adapter tag; personalization and intl number formatter options work on Symfony 8; on Symfony 8.2+ the Stimulus controllers are registered with AssetMapper, so StimulusBundle no longer throws "Could not find an asset mapper path that points to the personalization controller"
- **[Bugfix]** Option and config validation: `per_page_choices` accepts only integers, as the config node already did; `profiler.max_depth` fails on non-integer values instead of crashing the data collector; exporter options `use_headers`, `label`, `tempnam_dir` and `tempnam_prefix` are type-checked, so a non-string `label` fails when the exporter is built instead of during the export; `PaginationData::fromArray()` defaults the page to 1 instead of throwing a `TypeError`; `UnexpectedTypeException` implements the bundle's `ExceptionInterface`
- **[Bugfix]** Persistence no longer crashes for anonymous visitors: without a persistence subject, the table skips reading and saving persisted data and uses its defaults
- **[Bugfix]** Deprecated `data_table_form_aware`: its block no longer breaks the state controller when the table has no URL query parameters, and its deprecation notices name this bundle instead of `twig/twig`

## Deprecations

- `FilterTypeExtensionInterface::apply()` is deprecated, the bundle never calls it; use a filter handler or the `PRE_HANDLE` / `POST_HANDLE` filter events
- `setName()`, `setOptions()` and `setOption()` of the data table, action and exporter config builders now trigger the deprecation notice they've had in their docblocks since 0.14, pass the name and the options when you create the builder instead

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
