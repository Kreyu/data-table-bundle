# Filters

Filters narrow the table's query from user input: each filter passes its value to a handler that knows the query backend.
This page covers the backend-agnostic core in `src/Filter/`; Doctrine ORM filter types and their handler are in [bridges.md](bridges.md).

## Building a filter

Filters use the shared type machinery from [type-system.md](type-system.md):

- `FilterRegistry::getType()` resolves a type, its `getParent()` chain and its extensions through `TypeRegistryTrait`.
- `FilterFactory::createNamedBuilder()` resolves options in `ResolvedFilterType::createBuilder()`, then runs `ResolvedFilterType::buildFilter()`: parent first, then the type, then its extensions.
- `FilterFactory::createBuilder()` without a name uses the type's block prefix as the filter name.
- `FilterBuilder::getFilter()` locks a clone of the builder as the `FilterConfigInterface` and wraps it in `Filter`.
- `DataTable::addFilter()` keys filters by name and calls `Filter::setDataTable()`.
- `AbstractFilterType` sets the parent to `FilterType` and the block prefix to the short class name without `FilterType` or `Type`.

`FilterInterface` (`src/Filter/FilterInterface.php`) also gives the form name and query path:

- `Filter::getFormName()` replaces dots with `:` (`author.name` → `author:name`).
- `Filter::getQueryPath()` returns the `query_path` option, or the filter name when it's `null`.

## Options

`FilterType` (`src/Filter/Type/FilterType.php`) is the root type. `FilterType::buildFilter()` copies the form and operator options onto the builder.

| Option | Default | Meaning |
|---|---|---|
| `label` | `null` | `null` asks the table's label strategy with `LabelContext::Filter`; also takes `false`, a string or a `TranslatableInterface` |
| `label_translation_parameters` | `[]` | Passed to the view |
| `translation_domain` | `null` | `null` takes the table view's domain; also takes `false` or a string |
| `query_path` | `null` | Path the handler filters on; `null` falls back to the filter name |
| `form_type` | `TextType` | Type of the `value` field |
| `form_options` | `[]` | `Filter::getFormOptions()` adds `required: false` |
| `operator_form_type` | `OperatorType` | Type of the `operator` field |
| `operator_form_options` | `[]` | Options of the `operator` field |
| `default_operator` | `Operator::Equals` | Operator used when the user can't pick one |
| `supported_operators` | `[]` | The default operator is always added (`FilterConfigBuilder::getSupportedOperators()`) |
| `operator_selectable` | `false` | `true` adds the `operator` field to the form |
| `active_filter_formatter` | `null` | Callable `(FilterData, FilterInterface, array $options)` that formats the view's `value` |

`FilterType::buildView()` fills `FilterView::$data` and `FilterView::$value`, then copies the name, form name, query path, label, form and operator settings into `$view->vars`.
The view's `value` is `null` when the data has no value; otherwise it's the formatter's result, or the raw value without a formatter.

## Handlers

`ProxyQueryInterface` (`src/Query/ProxyQueryInterface.php`) only has `sort()`, `paginate()` and `getResult()`.
Filtering goes through a handler instead:

```php
// src/Filter/FilterHandlerInterface.php
public function handle(ProxyQueryInterface $query, FilterData $data, FilterInterface $filter): void;
```

- Each type sets its handler in `buildFilter()` with `$builder->setHandler(...)`. `FilterType` sets none.
- Without a handler, `FilterConfigBuilder::getHandler()` throws `BadMethodCallException` on the first `handle()`.
- Handlers cast the query to their backend's interface. `DoctrineOrmFilterHandler` throws `UnexpectedTypeException` for any other query.

Core types are their own handler and are registered in `src/Resources/config/filtration.php`:

| Type | Required option | Handler calls |
|---|---|---|
| `SearchFilterType` | `handler` (callable) | `handler($query, (string) $data->getValue(), $filter)` |
| `CallbackFilterType` | `callback` (callable) | `callback($query, $data, $filter)` |

`SearchFilterType` also defaults `form_type` to `SearchType` and `label` to `false`, and adds a `Search...` placeholder to `form_options.attr`.
Types implementing `SearchFilterTypeInterface` render in the search bar, not the filter panel.

## Applying filtration

`Filter::handle()` runs one filter:

1. dispatches `FilterEvents::PRE_HANDLE`
2. calls the handler with the event's data, so listeners can swap it with `PreHandleEvent::setData()`
3. dispatches `FilterEvents::POST_HANDLE` with the same data

`Filter::dispatch()` skips events without listeners.

`DataTable::filter()` drops the stored filtration form and calls `DataTable::applyFiltration()`, which:

1. returns when filtration is off
2. resets the query to a clone of the original query, so earlier filters are gone while sorting and pagination stay (`DataTable::sort()` and `DataTable::paginate()` also apply to the original)
3. dispatches `DataTableEvents::PRE_FILTER`; listeners can replace the data with `DataTableFiltrationEvent::setFiltrationData()`
4. syncs the data with the table: `appendMissingFilters()` adds the default operator for new filters, `removeRedundantFilters()` drops unknown names
5. calls `Filter::handle()` only for filters whose `FilterData::hasValue()` is true
6. writes the data to persistence when `$persistence` is `true` and filtration persistence is on
7. stores the data, resets the pagination and result set, and dispatches `POST_FILTER`

`DataTable::initialize()` applies the first non-null of these without persisting it (`DataTable::getInitialFiltrationData()`):

1. persisted data, when filtration persistence is on
2. `DataTableConfigInterface::getDefaultFiltrationData()`
3. `FiltrationData::fromDataTable()`, which gives every filter an empty value with its default operator

## Data

- `FilterData` (`src/Filter/FilterData.php`) holds a `value` and an optional `Operator`.
- `FilterData::hasValue()` is false for `null`, `''` and any empty array or `Countable`, such as an empty `ArrayCollection`.
- `FilterData::fromArray()` defaults a missing `value` to `''` and turns a string operator into the enum with `Operator::from()`.
- `FilterData::setOperator()` throws `UnexpectedTypeException` for anything but an `Operator` or `null`.
- `FiltrationData` (`src/Filter/FiltrationData.php`) maps filter name → `FilterData` and implements `ArrayAccess`.
- `FiltrationData::fromArray()` reads arrays with a `value` key through `FilterData::fromArray()`. Any other array or scalar becomes the value as is.
- `FiltrationData::hasActiveFilters()` and `hasActiveFiltersExcept()` check `hasValue()` on each entry. `DataTable::hasActiveFilters()` reads the former.

`Operator` (`src/Filter/Operator.php`) is a string-backed enum: `equals`, `not-equals`, `contains`, `not-contains`, `in`, `not-in`, `greater-than`, `greater-than-equals`, `less-than`, `less-than-equals`, `starts-with`, `ends-with`, `between`.
`Operator::getLabel()` returns the English label, which the `KreyuDataTable` domain translates.

## Form

- `DataTable::createFiltrationFormBuilder()` builds a `FiltrationDataType` named after the filtration parameter (`DataTableConfigInterface::getFiltrationParameterName()`). It throws `RuntimeException` when filtration is off.
- `HttpFoundationRequestHandler::filter()` submits the form from the request. Valid data goes to `DataTable::filter()`; an invalid form is kept with `DataTable::setFiltrationForm()`.
- `DataTableType::getFiltrationForm()` re-renders that invalid form, or builds a fresh one filled with the table's current `FiltrationData`.
- `FiltrationDataType` is a `GET` form without CSRF. It adds one `FilterDataType` per filter under `Filter::getFormName()`, with `Filter::getFormOptions()` and a getter/setter pair that reads and writes the filter's entry in `FiltrationData`.
- `FiltrationDataType::finishView()` sets the HTML `form` attribute on every child to the form's id, so fields can render outside the `<form>`. It moves search filter fields into the `search_fields` var.
- `FilterDataType` adds a `value` field. A `PRE_SUBMIT` listener turns a submitted `''` into `null`.
- With `operator_selectable`, `FilterDataType` adds an `operator` field. Its choices are the supported operators and its `empty_data` is the default operator. A view transformer turns that enum into its string value so the choice list accepts it.
- `FilterDataType`'s own `empty_data` is a `FilterData` with the default operator.
- `OperatorType` is an `EnumType` over `Operator`, labelled with `getLabel()` and translated in the `KreyuDataTable` domain.
- `DateRangeType` has `from` and `to` date fields. It maps two empty dates to `''` and anything else to `['from' => …, 'to' => …]`.

## Header filters

`DataTableBuilder::getDataTable()` turns a column's `filter` option into a filter (`DataTableBuilder::addColumnFilters()`):

- The filter takes the column's name, type and `filter_options`.
- `query_path` defaults to the column's string `property_path`, dot-joined. Property paths with an index (`[`) give no default.
- `DataTableType::createFiltrationFormView()` moves these fields into the `header_fields` var of the filtration form view.

## Clearing filters

`FilterClearUrlGenerator::generate()` builds the URL behind the `data_table_filter_clear_url()` Twig function:

1. starts from the current route params and the table's URL query parameters
2. blanks each given filter's value. Arrays keep their keys with `''` values.
3. sets the operator to `null` when it's selectable
4. sets the page parameter to `1` when pagination is on

## Gotchas

| Don't | What happens |
|---|---|
| Build a filter type without `setHandler()` in `buildFilter()` | `FilterConfigBuilder::getHandler()` throws `BadMethodCallException` on the first `handle()` |
| Expect a handler to run for an empty value | `DataTable::applyFiltration()` skips filters whose `hasValue()` is false |
| Call `addEventListener()` on a config after its dispatcher was read | `getEventDispatcher()` wrapped it in `ImmutableEventDispatcher`, which throws; add listeners in `buildFilter()` |
| Leave the default operator out of `supported_operators` to hide it | `getSupportedOperators()` adds it back |
| Implement `FilterTypeExtensionInterface::apply()` | Nothing calls it; use a handler or `PRE_HANDLE` |
| Read the filter data in an extension's `buildView()` | Extensions get `($view, $filter, $options)` without the data; read `$view->data` |
| Set a search filter type as a column's `filter` option | `LogicException` in `DataTableBuilder::addColumnFilters()`; add it with `addFilter()` |
| Set `form_options.attr` on a search filter | The `Search...` placeholder is lost, as the normalizer only adds `attr` when it's missing |
| Pass `visible` to `OperatorType` | It lands in the view vars, but no theme reads it |
| Call `FilterConfigBuilder::setEmptyData()` | Nothing reads it; the form's empty data comes from `FilterDataType` |

## Errors

| Condition | Exception | Where |
|---|---|---|
| Filter not attached to a table | `BadMethodCallException` | `Filter::getDataTable()` |
| No handler set | `BadMethodCallException` | `FilterConfigBuilder::getHandler()` |
| Handler gets another backend's query | `UnexpectedTypeException` | `DoctrineOrmFilterHandler::handle()` |
| Unknown filter type | `InvalidArgumentException` | `TypeRegistryTrait::getResolvedType()` |
| Type is its own ancestor | `LogicException` with the chain | `TypeRegistryTrait::getResolvedType()` |
| Type or extension doesn't implement the interface | `UnexpectedTypeException` | `TypeRegistryTrait::requireInstanceOf()` |
| Invalid options | the `OptionsResolver` exception, prefixed with filter name and type | `ResolvedFilterType::createBuilder()` |
| Unknown operator string | `ValueError` | `FilterData::fromArray()` |
| Operator that isn't an `Operator` | `UnexpectedTypeException` | `FilterData::setOperator()` |
| Filtration form built with filtration off | `RuntimeException` | `DataTable::createFiltrationFormBuilder()` |
| No filtration form factory set | `BadMethodCallException` | `DataTableConfigBuilder::getFiltrationFormFactory()` |
| Column header filter uses a search filter type, or a filter with the column's name exists | `LogicException` | `DataTableBuilder::addColumnFilters()` |
| Clear URL without a current request or `_route` | `LogicException` | `AbstractUrlGenerator::getCurrentRequest()`, `AbstractUrlGenerator::generateUrl()` |

## Tests

| Invariant | Test file |
|---|---|
| Form name, query path fallback, `PRE_HANDLE`/`POST_HANDLE` flow, empty collections have no value | `tests/Unit/Filter/FilterTest.php` |
| Immutable dispatcher, missing handler, default operator merged into supported ones | `tests/Unit/Filter/FilterConfigBuilderTest.php` |
| Builder, factory naming, registry parents, extensions and circular types | `tests/Unit/Filter/FilterBuilderTest.php`, `tests/Unit/Filter/FilterFactoryTest.php`, `tests/Unit/Filter/FilterRegistryTest.php` |
| Clear URL keeps route and query params and resets the page | `tests/Unit/Filter/FilterClearUrlGeneratorTest.php` |
| A new `filter()` replaces earlier filters and keeps sorting | `tests/Unit/DataTableTest.php` |

`FiltrationData`, the form types and `SearchFilterType` have no dedicated unit tests.

## Related

- [type-system.md](type-system.md)
- [bridges.md](bridges.md)
- [query-and-data-sources.md](query-and-data-sources.md)
- [core-data-table.md](core-data-table.md)
- [persistence.md](persistence.md)
- [columns.md](columns.md)
