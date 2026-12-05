# Actions

Renders the clickable controls of a table: toolbar actions, batch actions on selected rows, and per-row actions.
Actions use the shared type machinery from [type-system.md](type-system.md): `ActionRegistry` → `ResolvedActionType` → `ActionBuilder` → `Action` → `ActionView`.

## Contexts

`ActionContext` (`src/Action/ActionContext.php`) has three cases: `Global`, `Batch`, `Row`.
`ActionConfigBuilder` defaults to `Global`.

| Context | Builder method | View parent | Rendered by |
|---|---|---|---|
| `Global` | `DataTableBuilder::addAction()` | `DataTableView` | `DataTableType::createActionViews()`, the `action_bar_toolbar` block |
| `Batch` | `DataTableBuilder::addBatchAction()` | `DataTableView` | `DataTableType::createBatchActionViews()`, the `batch_action_bar_actions` block |
| `Row` | `DataTableBuilder::addRowAction()` | `ColumnValueView` | `ActionsColumnType::buildValueView()`, once per row |

- The builder sets the context only for actions added by name (`DataTableBuilder::resolveAction()`, `resolveBatchAction()`, `resolveRowAction()`) and in `createBatchAction()` / `createRowAction()`.
- Builder methods default to `ButtonActionType`. `DataTable::addAction()`, `addBatchAction()` and `addRowAction()` default to `ActionType`.
- `DataTableBuilder::getDataTable()` appends the `__actions` column (`ActionsColumnType`) when row actions exist, passing the row action builders as its `actions` option. It prepends the `__batch` checkbox column when batch actions exist.
- Row actions render only from that column's `actions` option. `DataTable::getRowActions()` is read only by the profiler (`DataTableDataCollector`).
- `ActionsColumnType` calls `getAction()` on each builder for every row, so every row gets a fresh `Action`. Its array form (`type`, `type_options`, `visible`) builds a `Row` action through the factory and skips it when `visible` (bool or callable on the row value) is false.

## Built-in types

All registered in `src/Resources/config/actions.php` and tagged `kreyu_data_table.action.type`.
`ActionType` is the root and implements `ActionTypeInterface` directly. Every other type extends `AbstractActionType`, whose `getParent()` returns `ActionType`.

| Type | Parent | Adds |
|---|---|---|
| `ActionType` | none | Base options and vars, see below |
| `LinkActionType` | `ActionType` | `href` (falls back to `#`), `route`, `route_params`, `target` |
| `ButtonActionType` | `LinkActionType` | Nothing; only the `button` block prefix |
| `FormActionType` | `ActionType` | `method`, `action`, `route`, `route_params`, `button_attr`, `csrf_token_id` |
| `ModalActionType` | `ActionType` | `href`, `route`, `route_params`, `size` (`null`, `sm`, `lg`, `xl`, `full`) |
| `DropdownActionType` | `ActionType` | `actions` (required, `ActionBuilderInterface[]` or row closure), `with_caret` (default `true`) |
| `LinkDropdownItemActionType` | `LinkActionType` | Nothing; only the `link_dropdown_item` block prefix |
| `RowDetailsActionType` | `ButtonActionType` | Toggle button for the row details row; label defaults to `Details` |

Constructor dependencies come from the container:

- `LinkActionType` and `FormActionType` take an optional `UrlGeneratorInterface`; `FormActionType` also takes an optional `security.csrf.token_manager`.
- `ModalActionType` requires `UrlGeneratorInterface`.

`ActionType::configureOptions()` defines `label`, `translation_domain`, `translation_parameters`, `block_prefix`, `attr`, `icon`, `icon_attr`, `icon_only`, `confirmation`, `visible`, `variant`, `disabled`, `disabled_reason`. Every one of them also accepts a `Closure`.

## Building the view

`Action::createView()` creates the view through the resolved type, then calls `ResolvedActionType::buildView()`. That runs parent first, then the inner type, then type extensions, and every level gets the raw options.

`ActionType::buildView()` sets:

- `identifier`: `{table}--{context}-action--{name}`, plus `--{rowIndex}` for row actions (`ActionType::getIdentifier()`)
- `block_prefixes`: the type's hierarchy from `ResolvedActionType::getBlockPrefixHierarchy()`, with the `block_prefix` option prepended when set
- `label`: the option, else the table's label strategy (`LabelContext::Action`)
- `translation_domain`: the option, else the table's
- `icon_only`: `true` only when the option is `true` and `icon` is non-empty
- `context`, and `batch` (`true` for `Batch`)
- the remaining base options as-is

Concrete types then add their own vars:

- `LinkActionType`: `href`, `target`
- `FormActionType`: `method`, `html_friendly_method`, `action`, `button_attr`, `form_id`, `csrf_token`
- `ModalActionType`: `href`, `size`
- `DropdownActionType`: `actions` (item views), `with_caret`
- `RowDetailsActionType`: `tag: button`, `href: null`, `target: null`, and `attr` wired to the `kreyu--data-table-bundle--row-details` Stimulus controller with `aria-controls` set to the row details id

`DataTableRenderer::renderAction()` renders the `kreyu_data_table_action` block. That block skips rendering when `visible` is false and adds a `title` for `icon_only` actions.
It then renders the first `action_<prefix>_control` block found in the table's themes, walking `block_prefixes` in order (`DataTableRenderer::getDecoratedViewContext()`). The root prefix `action` maps to `action_control`.

## Row closures

Row actions evaluate closure options against the row. `ResolvesRowActionClosuresTrait::resolveRowActionClosures()` runs only when the view parent is a `ColumnValueView`:

- Closures with one required parameter get the row value (`ColumnValueView::$value`; `ActionsColumnType` has no property path, so that's the row data).
- Closures with two or more required parameters also get the table's `url_query_parameters`.

Each type resolves only its own option list, in its own `buildView()`:

| Type | Options resolved per row |
|---|---|
| `ActionType` | All base options |
| `LinkActionType` | `href`, `route`, `route_params`, `target` |
| `FormActionType` | `action`, `route`, `route_params`, `method`, `button_attr`, `csrf_token_id` |
| `ModalActionType` | `href`, `route`, `route_params` |
| `DropdownActionType` | `actions` |

## URL resolution

`LinkActionType`, `FormActionType` and `ModalActionType` share `ResolvesActionUrlTrait::resolveActionUrl()`. It reads the type's URL option (`href` or `action`):

1. Setting both the URL option and `route` throws `LogicException`.
2. Row closures are resolved.
3. Any closure left in the URL option, `route` or `route_params` throws `LogicException`, because only row actions can resolve them.
4. Without `route`, the URL option is returned as-is.
5. With `route`, the URL generator builds the URL from `route` and `route_params`. A missing generator throws `LogicException`.

`ModalActionType::buildView()` throws `LogicException` first when neither `href` nor `route` is set.

## Forms and CSRF

- `method` defaults to `GET`, or `POST` when `csrf_token_id` is set.
- Methods other than `GET` and `POST` render as `POST` with a hidden `_method` input (`html_friendly_method`).
- With `csrf_token_id`, `FormActionType::getCsrfToken()` fetches the token and the `action_form_control` block renders it as a hidden `_token` input.
- `form_id` is `{table}-action-{name}-form`, plus `-{rowIndex}` for row actions.

## Confirmation

- `ActionType::buildAction()` calls `setConfirmable(false !== $options['confirmation'])`. Nothing in `src/` reads `isConfirmable()`; templates branch on the `confirmation` var.
- `ActionType::resolveConfirmationOption()` resolves `true` or an array against its own `OptionsResolver`: `translation_domain` (default `KreyuDataTable`), `label_title`, `label_description`, `label_confirm`, `label_cancel`, and `type` (`null`, `danger`, `warning` or `info`; default `danger`).
- The resolved array gets `identifier` copied from the action. The `action_confirmation_modal` block uses it as the `<dialog>` id.
- `action_confirmable_control` renders a trigger button plus the dialog, driven by the `kreyu--data-table-bundle--dialog` Stimulus controller. The link's `href`, `target` and batch target attributes move to the confirm button.

## Batch actions

- `has_batch_actions` turns on the `kreyu--data-table-bundle--batch` Stimulus controller and the `batch_action_bar` block.
- Link, form and modal control blocks add `data-kreyu--data-table-bundle--batch-target="identifierHolder"` when `batch` is true.
- `assets/controllers/batch.js` writes the selected row identifiers into each holder: as `name[]` query parameters on its `href`, as a data attribute, and as hidden inputs inside forms.

## Dropdowns

`DropdownActionType::buildView()` handles each item builder in `actions`:

1. It copies the dropdown's context onto the item builder.
2. It builds the item with `getAction()` and attaches the dropdown's data table.
3. It creates the item view with the dropdown's own parent, so row items get the same row.

Non-builder items throw `UnexpectedTypeException`.

## Gotchas

| Don't | What happens |
|---|---|
| Pass a builder from `createAction()` or the factory to `addBatchAction()` or `addRowAction()` | The builder keeps its `Global` context: `batch` stays false, so the batch Stimulus controller never fills in the selected rows, and the identifier says `global-action` |
| Call `DataTable::addRowAction()` on a built table | The action never renders; only the `__actions` column's `actions` option renders row actions |
| Use a closure for a base option, `target`, `method`, `button_attr` or `actions` on a global or batch action | The closure is left in the view vars unchecked: `visible` stays truthy, `label` fails in `trans`, `method` fails in `strtoupper()` |
| Use a closure for `href`, `action`, `route`, `route_params` or `csrf_token_id` on a global or batch action | `LogicException` |
| Use `RowDetailsActionType` outside a row, or on a table without the `row_details` option | `LogicException` |
| Set `csrf_token_id` together with `method: GET` | `LogicException`, since the token would end up in the URL |
| Read `Action::getDataTable()` before `setDataTable()` | `BadMethodCallException` |

## Errors

| Condition | Exception | Where |
|---|---|---|
| Action not attached to a table | `BadMethodCallException` | `Action::getDataTable()` |
| Setter called on a config from `getActionConfig()` | `BadMethodCallException` | `LockableBuilderTrait::ensureNotLocked()` |
| Unknown action type | `InvalidArgumentException` | `TypeRegistryTrait::getResolvedType()` |
| Circular type parents | `LogicException` (message lists the chain) | `TypeRegistryTrait::getResolvedType()` |
| Invalid option | Same `OptionsResolver` exception, message prefixed with action name and type | `ResolvedActionType::createBuilder()` |
| URL option and `route` both set | `LogicException` | `ResolvesActionUrlTrait::resolveActionUrl()` |
| URL option closure outside a row | `LogicException` | `ResolvesActionUrlTrait::resolveActionUrl()` |
| `route` without a URL generator | `LogicException` | `ResolvesActionUrlTrait::resolveActionUrl()` |
| Modal with neither `href` nor `route` | `LogicException` | `ModalActionType::buildView()` |
| `csrf_token_id` closure outside a row | `LogicException` | `FormActionType::buildView()` |
| `csrf_token_id` with `GET` | `LogicException` | `FormActionType::buildView()` |
| `csrf_token_id` resolves to a non-string | `LogicException` | `FormActionType::getCsrfToken()` |
| `csrf_token_id` without `symfony/security-csrf` | `LogicException` | `FormActionType::getCsrfToken()` |
| Dropdown item isn't an `ActionBuilderInterface` | `UnexpectedTypeException` | `DropdownActionType::buildView()` |
| Row details action outside a row or without `row_details` | `LogicException` | `RowDetailsActionType::getRowDetailsId()` |

## Tests

| Invariant | Test file |
|---|---|
| Registry resolves types, parents and extensions, and rejects cycles and invalid types | `tests/Unit/Action/ActionRegistryTest.php` |
| Config builder getters, context default and confirmable flag | `tests/Unit/Action/ActionConfigBuilderTest.php` |
| Factory names builders after the type's block prefix | `tests/Unit/Action/ActionFactoryTest.php` |
| Builder creates an action | `tests/Unit/Action/ActionBuilderTest.php` |
| CSRF token in the view, method switch to `POST`, `GET` and missing-manager errors, closure outside a row | `tests/Unit/Action/Type/FormActionTypeTest.php` |
| Builder sets the context of actions added by name | `tests/Unit/DataTableBuilderTest.php` |
| Row `disabled` options resolve per row; modal `size` reaches the view | `tests/Integration/DataTableBundleIntegrationTest.php` |
| Actions column, `icon_only` and row details render | `tests/Integration/ColumnRenderingTest.php` |
| Same-parent and recursive type fixtures | `tests/Fixtures/Action/Type/` |

## Related

- [type-system.md](type-system.md)
- [columns.md](columns.md)
- [core-data-table.md](core-data-table.md)
