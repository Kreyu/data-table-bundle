<h1>
    <p align="center">
        <img width="75px" src="./docs/src/public/logo.png"/>
        <br>DataTableBundle
    </p>
</h1>

<p align="center">
    Data tables for Symfony, built like Symfony forms.
    <br />
    <a href="#about">About</a>
    ·
    <a href="https://data-table-bundle.swroblewski.pl/">Documentation</a>
    ·
    <a href="https://data-table-bundle.swroblewski.pl/reference/types/data-table">Reference</a>
</p>

## About

Build data tables the way you build forms.
Define columns, filters, actions and exporters in a [type class] and reuse it across your app.

[type class]: https://data-table-bundle.swroblewski.pl/docs/introduction#similarity-to-form-component

Tables can be [sorted], [filtered] and [paginated], with keyset pagination for large Doctrine tables.
Users [personalize] the order and visibility of columns.
Filters, sorting, page and column layout can be [persisted] per user, so they survive a browser restart.

[sorted]: https://data-table-bundle.swroblewski.pl/docs/features/sorting
[filtered]: https://data-table-bundle.swroblewski.pl/docs/features/filtering
[paginated]: https://data-table-bundle.swroblewski.pl/docs/features/pagination
[personalize]: https://data-table-bundle.swroblewski.pl/docs/features/personalization
[persisted]: https://data-table-bundle.swroblewski.pl/docs/features/persistence

Rows can be [grouped] under group headers, or expanded to show [row details].
Tables update in place through Turbo frames, see [asynchronicity].

[grouped]: https://data-table-bundle.swroblewski.pl/docs/features/grouping
[row details]: https://data-table-bundle.swroblewski.pl/docs/features/row-details
[asynchronicity]: https://data-table-bundle.swroblewski.pl/docs/features/asynchronicity

Works with Doctrine ORM and arrays out of the box. Write a proxy query to [plug in any other data source].
[Themes] for Bootstrap 5, Tabler, daisyUI and Tailwind ship with the bundle, and every block can be overridden in Twig.
[Export] to CSV, XLS, XLSX, ODS, PDF and HTML through OpenSpout or PhpSpreadsheet.

[plug in any other data source]: https://data-table-bundle.swroblewski.pl/docs/features/data-sources
[Themes]: https://data-table-bundle.swroblewski.pl/docs/features/theming
[Export]: https://data-table-bundle.swroblewski.pl/docs/features/exporting

> [!WARNING]
> This bundle is still in development and can change drastically.
> It's **not production ready**: backwards compatibility isn't guaranteed until the first stable release.

## Familiarity

If you've worked with Symfony forms, you'll feel at home. Define the table in a type class:

```php
// src/DataTable/Type/ProductDataTableType.php

/**
 * @extends AbstractDataTableType<Product>
 */
class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('id', NumberColumnType::class)
            ->addColumn('name', TextColumnType::class, ['sort' => true])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('translation_domain', 'product');
    }
}
```

Create the table in a controller, the same way you create a form:

```php
// src/Controller/ProductController.php

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;

    public function index(Request $request, ProductRepository $repository): Response
    {
        $queryBuilder = $repository->createQueryBuilder('product');

        $dataTable = $this->createDataTable(ProductDataTableType::class, $queryBuilder);
        $dataTable->handleRequest($request);

        if ($dataTable->isExporting()) {
            return $this->file($dataTable->export());
        }

        return $this->render('product/index.html.twig', [
            'products' => $dataTable->createView(),
        ]);
    }
}
```

Render it in Twig with a single function:

```twig
{# templates/product/index.html.twig #}
<div class="card">
    {{ data_table(products, { title: 'Products' }) }}
</div>
```

Or generate the type from an entity:

```shell
bin/console make:data-table ProductDataTableType Product
```

## Installation

```shell
composer require kreyu/data-table-bundle
```

Then [enable the Stimulus controllers](https://data-table-bundle.swroblewski.pl/docs/installation#enable-the-stimulus-controllers).

## License

The MIT License (MIT). See [LICENSE](LICENSE).
