# Contributing

## Run the demo app

The demo app in `demo/` shows each feature of the bundle from your working tree on its own page, in every built-in theme. Start it in Docker:

```shell
make demo
```

Open `http://localhost:8090` and pick a theme. Each page shows one small table with one feature: sorting, filtering, keyset pagination, grouping, actions and more.
Switching the theme keeps the page you're on.
Port 8090 taken? Run `make demo DEMO_PORT=8091`.

Changes to the bundle's PHP, templates and Stimulus controllers show on the next page load.
Changed a class name in the Tailwind or daisyUI theme? Run `make demo` again to rebuild their CSS. It also resets the demo data.

Each visitor first clicks "Prepare my demo" and gets their own copy of the demo data in `demo/var/visitors/`, so archived products, filters and column layouts stay private.
Copies idle for 30 minutes are deleted when the next visitor prepares a demo, and `make demo` resets them all.

Stop it:

```shell
make demo-stop
```

## Run the checks

Tests and static analysis run in Docker, on PHP 8.1 by default:

```shell
make install    # build the image and install dependencies; rerun after editing composer.json
make test       # PHPUnit
make quality    # Mago: formatting, lint, static analysis
make fmt        # apply Mago formatting
make matrix     # PHPUnit on PHP 8.1–8.6 with lowest and highest dependencies
```

Mago checks against PHP 8.6 dependencies, so run `make install PHP_VERSION=8.6` before `make quality`.

## Documentation

The documentation is powered by the [VitePress](https://vitepress.dev/).

To preview the documentation locally, run this in the `docs` directory. It installs VitePress, serves the docs and rebuilds them on every change:

```shell
cd docs
npm install && npm run docs:dev
```
