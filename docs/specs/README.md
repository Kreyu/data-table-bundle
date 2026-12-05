# Architecture notes

These notes explain how the bundle works inside, for maintainers who already know Symfony Form.
For usage, see the user docs in [`docs/src/`](../src/). If a note disagrees with `src/`, the code is right, so fix the note.

## Start here

1. [architecture-overview.md](architecture-overview.md): subsystem map and request lifecycle
2. [type-system.md](type-system.md): type, resolved type, extension, registry, factory and builder, shared by every component
3. [core-data-table.md](core-data-table.md): `DataTable` runtime, request handling, views, events, parameter names

## Subsystems

| Note | Covers |
|---|---|
| [columns.md](columns.md) | Column types, value resolution, column options |
| [filters.md](filters.md) | Filter types, handlers, operators, filter forms |
| [actions.md](actions.md) | Global, row and batch actions, confirmation, URLs |
| [exporters.md](exporters.md) | Export pipeline, exporter types, export form |
| [query-and-data-sources.md](query-and-data-sources.md) | Proxy query, result set, offset pagination, sorting |
| [pagination-keyset.md](pagination-keyset.md) | Keyset (cursor) pagination |
| [persistence.md](persistence.md) | Per-user state storage |
| [personalization.md](personalization.md) | Column order and visibility chosen by the user |
| [bridges.md](bridges.md) | Doctrine ORM, OpenSpout, PhpSpreadsheet |
| [infrastructure.md](infrastructure.md) | DI and config, Twig and theming, profiler, maker, exceptions |

## Conventions

- Citations name the file and the method (`src/DataTable.php`, `DataTable::personalize()`), never line numbers.
- Each note ends with `Gotchas`, `Errors`, `Tests` and `Related` where they apply. `Tests` lists only test files that exist.
- [`CHANGELOG.md`](../../CHANGELOG.md) records what changed between releases. These notes describe only the current code.
