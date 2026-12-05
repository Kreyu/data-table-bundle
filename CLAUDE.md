# CLAUDE.md

`kreyu/data-table-bundle`: Symfony data tables, modelled on the Symfony Form component.
Types resolve through a registry. Each table goes builder → config → `DataTable` → `DataTableView`; type extensions decorate each step.

## Layout

| Path | What |
|------|------|
| `src/` | Bundle source, `Kreyu\Bundle\DataTableBundle\` |
| `src/{Column,Filter,Action,Exporter}/Type/` | Built-in types |
| `src/Bridge/` | Doctrine ORM, OpenSpout, PhpSpreadsheet integrations |
| `src/Resources/config/*.php` | Service definitions |
| `src/Resources/views/column/` | One template per column type (`value`, `header` blocks), extending the parent type's |
| `src/Resources/views/theme/` | Themes: `base` → `bootstrap_5` → `tabler`, `base` → `daisyui`/`tailwind`; `*icons*` themes define only `icon`; themed column templates in `theme/<theme>/column/`, found by convention (apps mirror it in `templates/data_table/`) |
| `src/Resources/translations/` | `KreyuDataTable.<locale>.yaml` |
| `tests/Unit/`, `tests/Integration/` | PHPUnit; fixtures in `tests/Fixtures/` |
| `tests/Types/` | `Mago\confirm()` checks of the `TData` chain |
| `docs/src/` | User docs (VitePress) |
| `docs/specs/` | Internal architecture notes |
| `demo/` | Symfony app, one page per feature across all 5 themes, Doctrine + SQLite, requires the bundle by path; `make demo` / `make demo-stop`; `export-ignore`d |

## Checks

Default PHP is 8.1, the supported minimum; `PHP_VERSION=8.6` tests the newest.

```bash
make install    # build image + composer update (rerun after editing composer.json)
make test       # PHPUnit
make quality    # Mago: fmt --check + lint + analyze
make fmt        # apply Mago formatting
make matrix     # PHPUnit on PHP 8.1–8.6 × lowest/highest deps
```

Mago has no baselines and must report zero issues. It checks against PHP 8.6 dependencies: run `make quality` after `make install PHP_VERSION=8.6`.

Done when `make test` and `make quality` pass.

## Rules

- **Share behavior through `getParent()`**, never PHP inheritance. Built-in types are `final`.
- **Other classes: interface or `final`.** Replaceable services (factories, generators, adapters) get an interface; the rest (value objects, events) are `final`.
- **Types and extensions register by autoconfiguration.**
- **Expose features through interfaces**, e.g. `DataTableConfigInterface::getPaginationFactory()`; list added methods under "Breaking changes" in `CHANGELOG.md`.
- **Rows are typed with `TData`** from the user's `@extends AbstractDataTableType<Row>`: everything carrying rows declares `@template TData = mixed` in plain, unprefixed tags; each new link gets a `tests/Types/` case.
- **Commit titles follow upstream style**, also via `/commit`: one imperative sentence, no prefix, no period, `#N` at the end, title only, e.g. `Add column visibility groups #241`.
- **Static methods only for pure functions.** Code reading services or state is an instance method, shared through a base class or trait.
- **Shared markup in `base.html.twig`, column markup in `column/*.html.twig`.** `bootstrap_5` and `tabler` override single blocks; themes add only themed column templates wrapping `parent()`.
- **Update user docs in the same change** for anything users touch: feature page in `docs/src/docs/features/`, `docs/src/reference/configuration.md` (YAML + PHP) for config, `docs/src/reference/twig.md` for theme blocks and Twig functions; match existing `::: code-group` / `::: tip` / `::: warning`.
- **Leave `docs/specs/` alone** unless asked.
