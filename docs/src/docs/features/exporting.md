# Exporting

Data tables can be _exported_ with [exporters](../components/exporters.md).

::: tip OpenSpout exporters need OpenSpout 4.23+ or 5.2+
Install it with `composer require openspout/openspout`.
On OpenSpout 5, styles don't merge; see [OpenSpout 5 styles](#openspout-5-styles).
:::

::: details Screenshots
![Export modal with the Tabler theme](/export_modal.png)
:::

[[toc]]

## Toggling the feature

By default, the exporting feature is **enabled** for every data table.
This can be configured with the `exporting_enabled` option:

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    exporting:
      enabled: true
```

```php [Globally (PHP)]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'exporting' => [
                'enabled' => true,
            ],
        ],
    ]);
};
```

```php [For data table type]
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'exporting_enabled' => true,
        ]);
    }
}
```

```php [For specific data table]
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function index()
    {
        $dataTable = $this->createDataTable(
            type: ProductDataTableType::class, 
            query: $query,
            options: [
                'exporting_enabled' => true,
            ],
        );
    }
}
```
:::

With the feature disabled, the `export()` method throws a `RuntimeException`.

::: tip Enabling the feature does not mean that any column will be exportable by itself.
By default, columns **are not** exportable. Exporting a table without an exportable column throws a `LogicException`.
:::

::: tip Exporting is enabled, but submitting an export form does nothing?
Ensure that the `handleRequest()` method of the data table is called:

```php
class ProductController
{
    public function index(Request $request)
    {
        $dataTable = $this->createDataTable(...);
        $dataTable->handleRequest($request); // [!code ++]
    }
}
```
:::

## Making the columns exportable

To make any column exportable, use its `export` option:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('id', NumberColumnType::class, [
                'export' => true,
            ])
        ;
    }
}
```

The column can be configured separately for the export by providing the array in the `export` option.
For example, to change the label of the column in the export:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('category', TextColumnType::class, [
                'export' => [
                    'label' => 'Category Name',
                ],
            ])
        ;
    }
}
```

## Default export configuration

The default export data, such as filename, exporter, strategy and a flag whether the personalization should be included,
can be configured using the data table builder's `setDefaultExportData()` method:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportData;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportStrategy;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->setDefaultExportData(ExportData::fromArray([
                'filename' => sprintf('products_%s', date('Y-m-d')),
                'exporter' => 'xlsx',
                'strategy' => ExportStrategy::IncludeAll,
                'include_personalization' => true,
            ]))
        ;
    }
}
```

If you leave a key out, it uses its default:

| Key                       | Default                      |
|---------------------------|------------------------------|
| `filename`                | Data table name              |
| `exporter`                | First exporter               |
| `strategy`                | `ExportStrategy::IncludeAll` |
| `include_personalization` | `true`                       |

## Handling the export form

In the controller, use the `isExporting()` method to make sure the request should be handled as an export:

```php
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;

    public function index(Request $request)
    {
        $dataTable = $this->createDataTable(ProductDataTableType::class);
        $dataTable->handleRequest($request);

        if ($dataTable->isExporting()) {
            return $this->file($dataTable->export())->deleteFileAfterSend();
        }
    }
}
```

## Exporting without user input

To export the data table manually, without user input, use the `export()` method directly:

```php
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;

    public function index()
    {
        $dataTable = $this->createDataTable(ProductDataTableType::class);

        // An instance of ExportFile, which extends the HttpFoundation File object
        $file = $dataTable->export();
        
        // For example, save it manually:
        $file->move(__DIR__);
        
        // Or return a BinaryFileResponse to download it in browser, and delete the file once it's sent:
        return $this->file($file)->deleteFileAfterSend();
    }
}
```

The export data (configuration, e.g. a filename) can be included by passing it directly to the `export()` method:

```php
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;

    public function index()
    {
        $dataTable = $this->createDataTable(ProductDataTableType::class);

        $exportData = ExportData::fromDataTable($dataTable);
        $exportData->filename = sprintf('products_%s', date('Y-m-d'));
        $exportData->includePersonalization = false;
        
        $file = $dataTable->export($exportData);
        
        // ...
    }
}
```

## Building on a built-in exporter

If your exporter type has no `export()` method, it uses its parent type's export.
Return a built-in type from `getParent()` and change only what you need, for example the default options:

```php
use Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type\XlsxExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\AbstractExporterType;
use OpenSpout\Common\Entity\Style\Style;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BoldHeaderXlsxExporterType extends AbstractExporterType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'header_row_style' => new Style(fontBold: true), // OpenSpout 4: (new Style())->setFontBold()
        ]);
    }

    public function getParent(): ?string
    {
        return XlsxExporterType::class;
    }
}
```

Then add it like any other exporter:

```php
$builder->addExporter('xlsx', BoldHeaderXlsxExporterType::class);
```

::: tip Need the parent's export only in some cases?
Define `export()` in your type and return `null` where the parent type should export.
If no type up to `ExporterType` returns a file, the export throws a `LogicException`.
:::

## OpenSpout 5 styles

Nothing to do on OpenSpout 4. On OpenSpout 5, each cell gets one style, and styles don't merge:

| Options set                                   | OpenSpout 4 | OpenSpout 5       |
|-----------------------------------------------|-------------|-------------------|
| `header_cell_style` and `header_row_style`    | merged      | cell style only   |
| `value_cell_style` and `value_row_style`      | merged      | cell style only   |
| a row or cell style and `default_row_style`   | merged      | row or cell style |

`default_row_style` styles only the cells that get no other style.
To keep the row's look in a styled cell, build the cell style from the row style:

```php
use Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type\XlsxExporterType;
use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;

$headerStyle = new Style(fontBold: true, backgroundColor: Color::YELLOW);
$highlightedHeaderStyle = $headerStyle->withFontColor(Color::RED);

$builder->addExporter('xlsx', XlsxExporterType::class, [
    'header_row_style' => $headerStyle,
    'header_cell_style' => fn (ColumnHeaderView $view): ?Style => $view->vars['label'] === 'Price' ? $highlightedHeaderStyle : null,
]);
```

OpenSpout 5 writes one style per `Style` object into the file.
Callables return a shared instance, like `$highlightedHeaderStyle` above, instead of `new Style()` per cell.

## Large exports

Doctrine ORM keeps every entity it loads in the EntityManager until the request ends.
"Export all pages" loads the rows in batches of 5000, so memory grows with every batch.

### Export DTOs or arrays

Export DTOs instead of entities. Doctrine doesn't keep DTOs, so the EntityManager stays empty.
Select the DTO with `NEW` in a `PRE_EXPORT` listener:

`src/Dto/ProductExportRow.php`

```php
namespace App\Dto;

final class ProductExportRow
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
    ) {}
}
```

`src/DataTable/Type/ProductDataTableType.php`

```php
use App\Dto\ProductExportRow;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Event\DataTableExportEvent;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('id', NumberColumnType::class, ['export' => true])
            ->addColumn('name', TextColumnType::class, ['export' => true])
        ;

        $builder->addEventListener(DataTableEvents::PRE_EXPORT, function (DataTableExportEvent $event): void {
            $event->getDataTable()->getQuery()->getQueryBuilder()->select(
                sprintf('NEW %s(product.id, product.name)', ProductExportRow::class),
            );
        });
    }
}
```

The listener changes the export's copy of the query, so the page still shows entities.
Exported columns read the DTO's properties: name them like the columns, or set the column's `export.property_path`.

To export arrays instead, set the hydration mode and read array keys in the exported columns:

```php
use Doctrine\ORM\AbstractQuery;

$builder
    ->addColumn('id', NumberColumnType::class, [
        'export' => ['property_path' => '[id]'],
    ])
;

$builder->addEventListener(DataTableEvents::PRE_EXPORT, function (DataTableExportEvent $event): void {
    $event->getDataTable()->getQuery()->setHydrationMode(AbstractQuery::HYDRATE_ARRAY);
});
```

### Clear the EntityManager between batches

The bundle never clears your EntityManager. To export entities, clear it yourself after each batch.
Two events fire around each batch of rows:

| Event                         | When                                                            |
|-------------------------------|-----------------------------------------------------------------|
| `DataTableEvents::PRE_BATCH`  | The batch is loaded; its rows aren't exported yet.              |
| `DataTableEvents::POST_BATCH` | Every row of the batch is exported; the next batch isn't loaded. |

Both dispatch a [`DataTableBatchEvent`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTableBatchEvent.php).
`getItems()` returns the batch's items, and `getDataTable()->getQuery()` returns the proxy query that loaded them.
They fire for every data source. A page is one batch, so rendering a page fires them once too.

```php
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableBatchEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

/**
 * @extends AbstractDataTableType<Product>
 */
class ProductDataTableType extends AbstractDataTableType
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(DataTableEvents::POST_BATCH, function (DataTableBatchEvent $event): void {
            if ($event->getDataTable()->isExporting()) {
                $this->entityManager->clear();
            }
        });
    }
}
```

With the `@extends` line, `$event->getItems()` yields `Product` in PHPStan, Psalm and Mago. PhpStorm needs a `@var` line; see [Typing rows](../usage.md#typing-rows).

`isExporting()` is `true` once `handleRequest()` reads an export request.
If you call `export()` without `handleRequest()`, call `setExportData()` first.

::: warning `clear()` detaches every entity, not only the exported ones
Entities your request loaded before the export are detached too, and Doctrine no longer flushes their changes.
To detach only the batch's items, replace `clear()` with:

```php
foreach ($event->getItems() as $product) {
    $this->entityManager->detach($product);
}
```
:::

To change the batch size, call `setBatchSize()` on the query in a `PRE_EXPORT` listener:

```php
$event->getDataTable()->getQuery()->setBatchSize(1000);
```

## Events

The following events are dispatched when `export()` method of the [`DataTableInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/DataTableInterface.php) is called:

::: info PRE_EXPORT
Dispatched before the exporter is called.
Can be used to modify the exporting data (configuration), e.g. to force an export strategy or change the filename.

**See**: [`DataTableEvents::PRE_EXPORT`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTableEvents.php)
:::

::: info POST_EXPORT
Dispatched after the exporter has created the file.
Can be used to change or replace the exported file, e.g. to pack it into a ZIP archive.

**See**: [`DataTableEvents::POST_EXPORT`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTableEvents.php)
:::

`PRE_EXPORT` dispatches a [`DataTableExportEvent`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTableExportEvent.php):

```php
use Kreyu\Bundle\DataTableBundle\Event\DataTableExportEvent;

class DataTableExportListener
{
    public function __invoke(DataTableExportEvent $event): void
    {
        $dataTable = $event->getDataTable();
        $exportData = $event->getExportData();
        
        // for example, modify the export data (configuration), then save it in the event
        $event->setExportData($exportData); 
    }
}
```

`POST_EXPORT` dispatches a [`DataTablePostExportEvent`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Event/DataTablePostExportEvent.php).
Read the file with `getExportFile()` and pass the new one to `setExportFile()`.
The data table returns the file from the event.
For example, to pack every export into a ZIP archive:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Event\DataTablePostExportEvent;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(DataTableEvents::POST_EXPORT, function (DataTablePostExportEvent $event) {
            $file = $event->getExportFile();
            $zipPath = tempnam(sys_get_temp_dir(), 'export_');

            $zip = new \ZipArchive();
            $zip->open($zipPath, \ZipArchive::OVERWRITE);
            $zip->addFile($file->getPathname(), $file->getFilename());
            $zip->close();

            $event->setExportFile(new ExportFile($zipPath, $file->getFilename().'.zip'));
        });
    }
}
```

`getExportData()` returns the export data the file was created with, e.g. the filename and the strategy.

`PRE_BATCH` and `POST_BATCH` fire around each batch of exported rows. See [Clear the EntityManager between batches](#clear-the-entitymanager-between-batches).