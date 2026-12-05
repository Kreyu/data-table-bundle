# Persistence

Stores each user's sorting, pagination, filtration and personalization between requests, so a table looks the same when they come back.
Every context is off by default: `<context>.persistence_enabled: false` in the bundle config.

## Contexts

`PersistenceContext` (`src/Persistence/PersistenceContext.php`) has one case per stored object:

| Case | Stored object | Written by |
|---|---|---|
| `Sorting` | `SortingData` | `DataTable::sort()` |
| `Pagination` | `PaginationData`, with the cursor cleared | `DataTable::paginate()` |
| `Filtration` | `FiltrationData` | `DataTable::filter()` via `applyFiltration()` |
| `Personalization` | `PersonalizationData` | `DataTable::personalize()` |

Each context has its own `*_persistence_enabled`, `*_persistence_adapter` and `*_persistence_subject_provider` table options, defaulting to the bundle config.

## Lifecycle

- **Read:** `DataTable::initialize()` calls `getInitial{Pagination,Sorting,Filtration,Personalization}Data()`. With persistence on, each reads the adapter first, then falls back to the config default, then to an empty or table-derived value.
- **Apply without writing back:** `initialize()` applies that data with `$persistence = false`.
- **Write:** `paginate()`, `sort()`, `filter()` and `personalize()` write through `DataTable::setPersistenceData()` when `$persistence` is `true` (the default) and the context's persistence is on.
- **Type check on read:** `DataTable::assertPersistenceDataClass()` rejects a stored value of the wrong class.

## Subject

The subject is the "per user" part of the key: `PersistenceSubjectInterface::getDataTablePersistenceIdentifier()`.
`PersistenceSubjectProviderInterface::provide()` returns one or throws `PersistenceSubjectNotFoundException`.

| Provider | Returns |
|---|---|
| `TokenStoragePersistenceSubjectProvider` | `PersistenceSubjectAggregate` of the logged-in user; the identifier comes from the user's `getDataTablePersistenceIdentifier()` if it implements `PersistenceSubjectInterface`, else from `UserInterface::getUserIdentifier()` |
| `StaticPersistenceSubjectProvider` | Itself, with a fixed identifier (default `static`) |

**Missing subjects skip persistence silently.** `DataTable::getPersistenceSubject()` catches `PersistenceSubjectNotFoundException` and returns `null`. Reads then return nothing and writes do nothing, so anonymous users get no persistence and no error.

## Adapter

`PersistenceAdapterInterface` (`src/Persistence/PersistenceAdapterInterface.php`) has `read($dataTable, $subject)` and `write($dataTable, $subject, $data)`.
Autoconfiguration tags implementations `kreyu_data_table.persistence.adapter`, but nothing reads that tag. Tables get adapters only through the `*_persistence_adapter` options.

`CachePersistenceAdapter` (`src/Persistence/CachePersistenceAdapter.php`) stores data in a Symfony `CacheInterface`:

- The key is `urlencode()` of table name, adapter prefix and subject identifier, joined by `_`.
- `write()` deletes the key, then stores the data through `CacheInterface::get()`.
- On a `TagAwareCacheInterface`, items get the tag `kreyu_data_table_persistence_<subject id>` (`CachePersistenceAdapter::getTagName()`).

## Clearing

`PersistenceClearerInterface::clear($subject)` drops everything stored for one subject.

- `ChainPersistenceClearer` is the `PersistenceClearerInterface` alias. It calls every service tagged `kreyu_data_table.persistence.clearer`.
- `CachePersistenceClearer` invalidates the subject's tag on the default pool and throws `LogicException` if the pool isn't tag-aware.
- Clearers aren't autoconfigured. Tag your own clearer by hand.

## Services and defaults

| Service | What |
|---|---|
| `kreyu_data_table.persistence.cache.default` | Tagged filesystem cache pool, prepended in `KreyuDataTableExtension::prepend()` when FrameworkBundle is present |
| `kreyu_data_table.persistence.adapter.cache` | Abstract `CachePersistenceAdapter` on that pool (`src/Resources/config/filtration.php`) |
| `kreyu_data_table.{sorting,pagination,personalization}.persistence.adapter.cache` | Children with prefix = context name (`src/Resources/config/personalization.php`) |
| `kreyu_data_table.filtration.persistence.adapter.cache` | Same, for filtration (`src/Resources/config/filtration.php`) |
| `kreyu_data_table.persistence.subject_provider.token_storage` | `TokenStoragePersistenceSubjectProvider` (`src/Resources/config/core.php`) |
| `kreyu_data_table.persistence.subject_provider.static` | `StaticPersistenceSubjectProvider` |

`DefaultConfigurationPass` fills the bundle-level defaults, only for contexts with `persistence_enabled: true` in the bundle config:

- adapter → `kreyu_data_table.<context>.persistence.adapter.cache`, if a `CacheInterface` service exists
- subject provider → the `PersistenceSubjectProviderInterface` alias. The pass points that alias at the token storage provider when the app hasn't set it and `TokenStorageInterface` exists.

## Gotchas

| Don't | What happens |
|---|---|
| Turn on `*_persistence_enabled` per table while the bundle config leaves it off | The pass fills no adapter or provider, so the first read throws `RuntimeException` |
| Expect an error when no user is logged in | The subject is `null` and persistence is skipped |
| Clear persistence on a cache pool without tags | `CachePersistenceClearer::clear()` throws `LogicException` |
| Expect the keyset cursor to be restored | `paginate()` stores `PaginationData` with the cursor set to `null` |

## Errors

| Condition | Exception | Where |
|---|---|---|
| Persistence read or written while the context is off | `RuntimeException` | `DataTable::ensurePersistenceEnabled()` |
| Persistence on without an adapter | `RuntimeException` | `DataTable::getPersistenceAdapter()` |
| Persistence on without a subject provider | `RuntimeException` | `DataTable::getPersistenceSubject()` |
| Stored value has the wrong class | `RuntimeException` | `DataTable::assertPersistenceDataClass()` |
| No subject found | `PersistenceSubjectNotFoundException`, caught | `TokenStoragePersistenceSubjectProvider::provide()` |
| Clearing a cache without tags | `LogicException` | `CachePersistenceClearer::clear()` |

## Tests

| Invariant | Test file |
|---|---|
| Tag name, URL-encoded cache key | `tests/Unit/Persistence/CachePersistenceAdapterTest.php` |
| Tag invalidation, non-tag-aware cache fails | `tests/Unit/Persistence/CachePersistenceClearerTest.php` |
| User and `PersistenceSubjectInterface` users resolve, no user throws | `tests/Unit/Persistence/TokenStoragePersistenceSubjectProviderTest.php` |
| Static identifier | `tests/Unit/Persistence/StaticPersistenceSubjectProviderTest.php` |

## Related

- [core-data-table.md](core-data-table.md)
- [personalization.md](personalization.md)
- [pagination-keyset.md](pagination-keyset.md)
- [infrastructure.md](infrastructure.md)
