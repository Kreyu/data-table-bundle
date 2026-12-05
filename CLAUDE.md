# CLAUDE.md

`kreyu/data-table-bundle`: a Symfony bundle for data tables, modelled on the Symfony Form component.
Types resolve through a registry. Each table goes builder → config → `DataTable` → `DataTableView`, and type extensions decorate each step.

## Layout

| Path | What |
|------|------|
| `src/` | Bundle source, `Kreyu\Bundle\DataTableBundle\` |
| `src/{Column,Filter,Action,Exporter}/Type/` | Built-in types |
| `src/Bridge/` | Doctrine ORM, OpenSpout, PhpSpreadsheet integrations |
| `src/Resources/config/*.php` | Service definitions |
| `src/Resources/views/column/` | One template per column type (`value`, `header` blocks), extending the parent type's |
| `src/Resources/views/theme/` | Twig themes: `base` → `bootstrap_5` → `tabler`, `base` → `daisyui`/`tailwind`; `*icons*` themes define only the `icon` block; themed column templates in `theme/<theme>/column/`, found by convention (apps mirror it in `templates/data_table/`) |
| `src/Resources/translations/` | `KreyuDataTable.<locale>.yaml` |
| `tests/Unit/`, `tests/Integration/` | PHPUnit; shared fixtures in `tests/Fixtures/` |
| `docs/src/` | User docs (VitePress) |
| `docs/specs/` | Internal architecture notes |
| `demo/` | Symfony app with one page per theme on Doctrine + SQLite, requires the bundle by path; `make demo` / `make demo-stop`; `export-ignore`d |

## Checks

Default PHP is 8.1, the supported minimum; set `PHP_VERSION=8.6` to test the newest.

```bash
make install    # build image + composer update (rerun after editing composer.json)
make test       # PHPUnit
make quality    # Mago: fmt --check + lint + analyze
make fmt        # apply Mago formatting
make matrix     # PHPUnit on PHP 8.1–8.6 × lowest/highest deps
```

Mago runs without baselines and must report zero issues. It checks against PHP 8.6 dependencies, so run `make quality` after `make install PHP_VERSION=8.6`.

You're done when `make test` and `make quality` pass.

## Rules

- **Share behavior through `getParent()`**, never PHP inheritance. Built-in types are `final`.
- **Other classes: interface or `final`.** Anything replaceable (factories, generators, adapters) gets an interface and stays open; classes without one (value objects, events) are `final`.
- **New types and extensions register themselves.** Implement the interface; DI autoconfiguration adds the tag.
- **Expose features through interfaces.** New config and behavior get methods on the matching interface (e.g. `DataTableConfigInterface::getPaginationFactory()`). That breaks third-party implementers, so list the added methods under "Breaking changes" in `CHANGELOG.md`.
- **Rows are typed with `TData`.** The user's `@extends AbstractDataTableType<Row>` is the source. Everything that carries rows declares `@template TData = mixed` and passes it on in plain, unprefixed tags, which PhpStorm, PHPStan, Psalm and Mago all read. Every new link gets a `Mago\confirm()` case in `tests/Types/`.
- **Commit titles follow upstream style.** One imperative sentence, no prefix, no period, issue or PR at the end: `Add column visibility groups #241`, `Fix BooleanColumnType not rendering after 0.30.0`, `Improve documentation about action variants`.
- **Static methods only for pure functions.** Anything that reads services or state (request stack, config) is an instance method, shared through a base class or trait.
- **Shared markup goes in `base.html.twig`, column markup in `column/*.html.twig`.** `bootstrap_5` and `tabler` override single blocks only; themes add only themed column templates that wrap `parent()`.
- **Keep the user docs current in the same change.** Anything users touch counts: options, config keys, public methods, theme blocks, behavior. Update:
  - feature page in `docs/src/docs/features/`
  - `docs/src/reference/configuration.md` (YAML and PHP examples) for config
  - `docs/src/reference/twig.md` for theme blocks or Twig functions
  - match the existing `::: code-group` tabs and `::: tip` / `::: warning` callouts
- **Leave `docs/specs/` alone** unless asked.
