# Personalization

Lets users reorder columns and show or hide them, with the state optionally stored per user.
It's off by default: `personalization.enabled: false` in the bundle config.

## Model

- `PersonalizationData` (`src/Personalization/PersonalizationData.php`) maps column name → `PersonalizationColumnData`.
- `PersonalizationColumnData` (`src/Personalization/PersonalizationColumnData.php`) holds `name`, `priority` (int, default `0`) and `visible` (bool, default `true`).
- `PersonalizationData::fromArray()` validates the shape with `OptionsResolver` and fills a missing `name` from the array key.
- `PersonalizationData::fromDataTable()` builds the data from the table's personalizable columns, taking each column's `priority` and `visible` options.
- `PersonalizationData::addColumn()` throws `InvalidArgumentException` for a column whose `personalizable` option is `false`.
- `PersonalizationColumnData::getPriority()` still reads a dynamic `order` property into `priority`, so objects unserialized from older cache entries keep their order.

## Initial state

`DataTable::initialize()` calls `personalize($data, persistence: false)` with the first non-null of:

1. persisted data, when `personalization_persistence_enabled` is on (`DataTable::getInitialPersonalizationData()`)
2. `DataTableConfigInterface::getDefaultPersonalizationData()`
3. `PersonalizationData::fromDataTable()`

## Applying data

`DataTable::personalize()` returns early when personalization is off. Otherwise it:

1. dispatches `DataTableEvents::PRE_PERSONALIZE`; listeners can replace the data on `DataTablePersonalizationEvent`
2. syncs the data with the table: `addMissingColumns()` adds new personalizable columns, `removeRedundantColumns()` drops unknown and non-personalizable ones
3. writes it to persistence when `$persistence` is `true` and persistence is on
4. stores it and dispatches `POST_PERSONALIZE`

Column accessors in `src/DataTable.php` read the stored data only for personalizable columns, and only while personalization is on:

| Method | Uses |
|---|---|
| `getColumns()` | Personalized priority, else the column's `priority` option; sorted descending |
| `getVisibleColumns()` / `getHiddenColumns()` | Personalized `visible`, else the column's `visible` option, then the selected column visibility group (`isColumnVisible()`) |
| `getExportableColumns()` | Same rules, but the column's `export` option can override `visible`, `personalizable` and `priority` (`getColumnExportOptions()`) |

`DataTable::export()` resets the clone's data to `PersonalizationData::fromDataTable()` when `ExportData::$includePersonalization` is `false`.

## Form

- `HttpFoundationRequestHandler::personalize()` builds the form with `DataTable::createPersonalizationFormBuilder()`, submits it from the request and passes valid data to `DataTable::personalize()`.
- The form is named after the `personalization` parameter (`DataTableConfigInterface::getPersonalizationParameterName()`).
- `PersonalizationDataType` (`src/Personalization/Form/Type/PersonalizationDataType.php`) is a `columns` `CollectionType` of `PersonalizationColumnDataType` with `allow_add: true`.
- A `PRE_SET_DATA` listener keys the collection by `FormUtil::getFormName()`, so dotted column names (`author.name`) become `author:name` form names.
- `PersonalizationDataType::finishView()` copies each column's `label`, `translation_domain` and `translation_parameters` from `DataTableView::$nonPersonalizedHeaderRow`.
- `PersonalizationColumnDataType` has three `HiddenType` fields: `name`, `priority`, `visible`. A `CallbackTransformer` turns `visible` into an int for the form and back into a bool.
- The `personalization_form` block in `base.html.twig` renders the visible and hidden column lists. The Stimulus controller `assets/controllers/personalization.js` fills the hidden fields when the user drags columns.

## Persistence

Personalization is the `PersistenceContext::Personalization` context. The bundle registers a cache adapter for it, `kreyu_data_table.personalization.persistence.adapter.cache` with prefix `personalization` (`src/Resources/config/personalization.php`). See [persistence.md](persistence.md).

## Gotchas

| Don't | What happens |
|---|---|
| Add a non-personalizable column to `PersonalizationData` | `InvalidArgumentException` |
| Build the personalization form view without `data_table_view` | `LogicException` in `PersonalizationDataType::finishView()` |
| Expect `personalize()` to work with personalization off | It returns without dispatching events or storing data |
| Expect a stored order or visibility to survive the column's `personalizable: false` | `removeRedundantColumns()` drops it on the next `personalize()` |

## Errors

| Condition | Exception | Where |
|---|---|---|
| Non-personalizable column added | `InvalidArgumentException` | `PersonalizationData::addColumn()` |
| Form view built without `data_table_view` or its header row | `LogicException` | `PersonalizationDataType::finishView()` |
| Form builder requested with personalization off | `RuntimeException` | `DataTable::createPersonalizationFormBuilder()` |
| No form factory set | `BadMethodCallException` | `DataTableConfigBuilder::getPersonalizationFormFactory()` |
| Persistence on without an adapter or subject provider | `RuntimeException` | `DataTable::getPersistenceAdapter()`, `DataTable::getPersistenceSubject()` |
| Persisted value isn't a `PersonalizationData` | `RuntimeException` | `DataTable::assertPersistenceDataClass()` |

## Tests

| Invariant | Test file |
|---|---|
| Column order, visibility and export follow personalization, and ignore it when it's off | `tests/Unit/DataTableTest.php` |
| Column visibility groups filter visible, hidden and exportable columns | `tests/Unit/DataTableTest.php` |
| Config builder getters and setters | `tests/Unit/DataTableConfigBuilderTest.php` |

`PersonalizationData` and the form types have no dedicated unit tests.

## Related

- [persistence.md](persistence.md)
- [columns.md](columns.md)
- [core-data-table.md](core-data-table.md)
- [infrastructure.md](infrastructure.md)
