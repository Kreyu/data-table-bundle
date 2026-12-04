# Contributing

## Run the demo app

The demo app in `demo/` shows the bundle from your working tree in every built-in theme. Start it in Docker:

```shell
make demo
```

Open `http://localhost:8090`. Each theme has its own page with the same two tables: one uses every built-in column type, filter, action and export, the other groups rows by category.
Port 8090 taken? Run `make demo DEMO_PORT=8091`.

Changes to the bundle's PHP, templates and Stimulus controllers show on the next page load.
Changed a class name in the Tailwind or daisyUI theme? Run `make demo` again to rebuild their CSS. It also resets the demo data.

Stop it:

```shell
make demo-stop
```

## Documentation

The documentation is powered by the [VitePress](https://vitepress.dev/).

To preview the documentation locally, run this in the `docs` directory. It installs VitePress, serves the docs and rebuilds them on every change:

```shell
cd docs
npm install && npm run docs:dev
```
