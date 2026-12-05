# Type system

Turns a type class into a populated builder for data tables, columns, filters, actions and exporters, the way Symfony Form resolves form types.
This page covers only where the bundle differs from Form; the component specs cover their own types, options and view variables.

## Pieces

Each component has the same set of classes. Data-table names are shown; the others swap the prefix (`Column`, `Filter`, `Action`, `Exporter`) and live in `src/<Component>/`.

| Role | Data table | Form counterpart |
|---|---|---|
| Type | `DataTableTypeInterface`, `AbstractDataTableType`, root `DataTableType` | `FormTypeInterface`, `AbstractType`, `FormType` |
| Type extension | `DataTableTypeExtensionInterface`, `AbstractDataTableTypeExtension` | `FormTypeExtensionInterface` |
| Resolved type | `ResolvedDataTableType`, built by `ResolvedDataTableTypeFactory` | `ResolvedFormType` |
| Registry | `DataTableRegistry`, all five sharing `TypeRegistryTrait` | `FormRegistry` |
| Factory | `DataTableFactory` | `FormFactory` |
| Builder, config, instance | `DataTableBuilder` → `DataTableConfigInterface` → `DataTable` | `FormBuilder` → `FormConfigInterface` → `Form` |

```mermaid
flowchart LR
    Factory["DataTableFactory::createNamedBuilder()"] --> Registry["DataTableRegistry::getType()"]
    Registry --> Resolved[ResolvedDataTableType]
    Resolved -->|"createBuilder()"| Builder[DataTableBuilder]
    Factory -->|"buildDataTable()"| Builder
    Builder -->|"getDataTable()"| Table[DataTable]
    Table -->|"createView()"| View[DataTableView]
```

## Type contracts

Every type has `configureOptions()` and `getParent(): ?string`, which returns a type class or `null`.
The rest differs per component:

| Component | Build method | View methods | Identity | Extra |
|---|---|---|---|---|
| Data table | `buildDataTable()` | `buildView()`, `buildExportView()` | `getName()` | `createDefaultQuery()` |
| Column | `buildColumn()` | `buildHeaderView()`, `buildValueView()`, `buildExportHeaderView()`, `buildExportValueView()` | `getBlockPrefix()` | |
| Filter | `buildFilter()` | `buildView()`, which also receives `FilterData` | `getBlockPrefix()` | |
| Action | `buildAction()` | `buildView()` | `getBlockPrefix()` | |
| Exporter | `buildExporter()` | none | `getName()` | `export()` |

- `Abstract*Type` classes implement every method as a no-op, and `getParent()` returns the component's root type.
- Their name or block prefix comes from `StringUtil::fqcnToShortName()` with the suffixes `<Component>Type` and `Type`: `App\DataTable\ProductDataTableType` becomes `product`.
- Root types (`DataTableType`, `ColumnType`, `FilterType`, `ActionType`, `ExporterType`) return `null` from `getParent()`.
- Built-in types are `final`. Share behavior through `getParent()`.

## Resolved types

Build and view methods delegate like `ResolvedFormType`: parent first, then the inner type, then each extension in order.
`getOptionsResolver()` clones the parent's resolver, lets the inner type and the extensions configure it, and caches it.

Where the bundle differs:

- `ResolvedDataTableType::createDefaultQuery()` asks the inner type first and the parent only when that returns `null`. Extensions aren't asked.
- `ResolvedExporterType::export()` asks the inner type first, then walks up the parents until one returns an `ExportFile`. Extensions aren't asked. If even the root returns `null`, it throws `LogicException`.
- Exporter extensions have only `buildExporter()` and `configureOptions()`.
- Filter extensions' `buildView()` gets no `FilterData`: `ResolvedFilterType::buildView()` passes `$view, $filter, $options` to them.
- `createBuilder()` rethrows `OptionsResolver` exceptions as the same class. The message names the type, and for columns, filters, actions and exporters also the builder name.

## Block prefixes

Only actions pick their Twig block through a prefix chain:

1. `ResolvedActionType::getBlockPrefixHierarchy()` returns the type's prefix and then each parent's, without duplicates: `ButtonActionType` gives `button`, `link`, `action`.
2. `ActionType::buildView()` puts the `block_prefix` option in front, if set, and stores the list as the `block_prefixes` view variable.
3. `DataTableRenderer::getDecoratedViewContext()` renders the first `action_<prefix>_control` block that the table's themes define. The root prefix `action` maps to `action_control`.

`ColumnType::getColumnBlockPrefixes()` writes the same chain into the columns' `block_prefixes` variable.
Columns still render from the template in their `template` option, found by `ColumnTemplateResolver` (see [columns.md](columns.md)).
Data tables and filters have no prefix chain.

## Registry

`TypeRegistryTrait` (`src/TypeRegistryTrait.php`, `@internal`) holds the lookup for all five registries.
Each registry's `getType()` calls `TypeRegistryTrait::getResolvedType()` with a label, the type and extension interfaces, and a closure that resolves the parent through `getType()` and calls its `Resolved*TypeFactory`.

- Types come from a PSR container keyed by type class. They're built on the first `getType()`; `hasType()` asks only the container.
- Extensions arrive grouped by extended type class and are used as given. Sorting and grouping happen at compile time (see [registration](#registration)).
- Extensions follow the registry key, not the instance class. A decorated type keeps the extensions of the class it replaces.
- The registry checks every type and extension instance against its interface and throws `UnexpectedTypeException` on a mismatch.
- `$checkedTypes` tracks the chain being resolved. A type that reappears throws `LogicException`: `Circular reference detected for data table type "X" (A > B > X).`
- There's no `FormExtensionInterface` layer and no type guessers. The registry is the only lookup.
- `DataTableRegistry` also holds the proxy query factories and rejects anything that isn't a `ProxyQueryFactoryInterface`.

## Factory

`*Factory::createNamedBuilder()` resolves the type, calls `createBuilder()` on it, then calls the build method with the builder's resolved options.
The builder comes back populated; `create()` and `createNamed()` call `getDataTable()`, `getColumn()` and so on, on it.

- `createBuilder()` without a name uses `getName()` for data tables and exporters, and `getBlockPrefix()` for columns, filters and actions.
- `DataTableFactory::createNamedBuilder()` sets the query before `buildDataTable()` runs. It takes `$data`, or `createDefaultQuery()` when `$data` is `null`, and turns it into a `ProxyQueryInterface` in `DataTableFactory::createProxyQuery()`:
  - `null` stays `null`, and the table has no query.
  - `ProxyQueryInterface` passes through.
  - Anything else goes to the first proxy query factory whose `supports()` returns true. If none does, it throws `UnexpectedTypeException`.

## Registration

Nothing to do when adding a type or an extension: implement the interface and autoconfiguration tags it.

- `KreyuDataTableExtension::$autoconfiguration` maps each type and extension interface to a tag, such as `kreyu_data_table.column.type` and `kreyu_data_table.column.type_extension`. It also tags `PersistenceAdapterInterface` and `ProxyQueryFactoryInterface`.
- `RegisterTypesPass` (`src/DependencyInjection/RegisterTypesPass.php`, before optimization) fills the first two arguments of each registry service (`kreyu_data_table.registry`, `kreyu_data_table.column.registry` and so on):
  - Argument 0 is a service locator of the tagged types, keyed by the definition's class. `RegisterTypesPass::findDefinitionClass()` follows `ChildDefinition` parents.
  - Argument 1 holds the tagged extensions, sorted by tag `priority` and grouped by their class's static `getExtendedTypes()` in `TypeExtensionUtil::groupByExtendedType()`. Each group is a lazy `IteratorArgument`.
- With `kernel.debug`, `src/Resources/config/debug.php` decorates every `Resolved*TypeFactory` with a profiler proxy from `src/DataCollector/Proxy/`.

## Row generics

Only the data-table side carries the row type `TData`:

- `DataTableTypeInterface` and `AbstractDataTableType` declare `@template TData = mixed` and pass it to `DataTableBuilderInterface`, `DataTableInterface` and `DataTableView`.
- `DataTableFactoryInterface` and `DataTableFactoryAwareTrait` take `class-string<DataTableTypeInterface<TData>>` and return a builder or table of `TData`. So `createDataTable(UserDataTableType::class)` gives `DataTableInterface<User>`.
- Resolved types, registries and the column, filter, action and exporter types carry no `TData`.
- Every new link gets a `Mago\confirm()` case in `tests/Types/`.

## Gotchas

| Don't | What happens |
|---|---|
| Instantiate a type with `new` and use it directly | Parents and extensions never run; only the registry applies them |
| Extend a built-in type in PHP | Fatal error, since built-in types are `final`; use `getParent()` |
| Read `FilterData` in a filter extension's `buildView()` | It isn't passed; only the type's own `buildView()` gets it |
| Expect an exporter extension to change the export | `export()` runs only on the type and its parents |
| Tag a type service whose class can't be resolved | `RegisterTypesPass` throws at container compile time |

## Errors

| Condition | Exception | Where |
|---|---|---|
| Unknown type class | `InvalidArgumentException` | `TypeRegistryTrait::getResolvedType()` |
| Circular or self `getParent()` | `LogicException` with the chain | `TypeRegistryTrait::getResolvedType()` |
| Type or extension doesn't implement the component's interface | `UnexpectedTypeException` | `TypeRegistryTrait::requireInstanceOf()` |
| Invalid option | Same `OptionsResolver` exception, message prefixed with the type | `Resolved*Type::createBuilder()` |
| No exporter type up to the root returns a file | `LogicException` | `ResolvedExporterType::export()` |
| No proxy query factory supports the data | `UnexpectedTypeException` | `DataTableFactory::createProxyQuery()` |
| Proxy query factory of the wrong class | `UnexpectedTypeException` | `DataTableRegistry::setProxyQueryFactories()` |
| Setter called on a config from `get*Config()` | `BadMethodCallException` | `LockableBuilderTrait::ensureNotLocked()` |
| Tagged type or extension service without a class | DI `InvalidArgumentException` | `RegisterTypesPass::getServiceClass()` |

## Tests

| Invariant | Test file |
|---|---|
| Registry resolves types, parents and extensions, rejects cycles and invalid types, builds types lazily, keeps extensions of decorated types | `tests/Unit/DataTableRegistryTest.php`, `tests/Unit/Column/ColumnRegistryTest.php`, `tests/Unit/Filter/FilterRegistryTest.php`, `tests/Unit/Action/ActionRegistryTest.php`, `tests/Unit/Exporter/ExporterRegistryTest.php` |
| Factory returns populated builders, names them, and turns data into a proxy query | `tests/Unit/DataTableFactoryTest.php`, `tests/Unit/Column/ColumnFactoryTest.php`, `tests/Unit/Filter/FilterFactoryTest.php`, `tests/Unit/Action/ActionFactoryTest.php`, `tests/Unit/Exporter/ExporterFactoryTest.php` |
| Configs from a builder reject setters | `tests/Unit/DataTableConfigBuilderTest.php`, `tests/Unit/Column/ColumnConfigBuilderTest.php`, `tests/Unit/Filter/FilterConfigBuilderTest.php` |
| `fqcnToShortName()` naming | `tests/Unit/Util/StringUtilTest.php` |
| `TData` reaches builders, queries, tables and events | `tests/Types/` |
| Recursive and same-parent type fixtures | `tests/Fixtures/*/Type/Recursive*.php`, `tests/Fixtures/*/Type/*WithSameParentType.php` |

<!-- UNVERIFIED: no test covers RegisterTypesPass (priority sorting, grouping by getExtendedTypes(), class-less services). -->

## Related

- [architecture-overview.md](architecture-overview.md)
- [core-data-table.md](core-data-table.md)
- [columns.md](columns.md)
- [filters.md](filters.md)
- [actions.md](actions.md)
- [exporters.md](exporters.md)
- [query-and-data-sources.md](query-and-data-sources.md)
- [infrastructure.md](infrastructure.md)
