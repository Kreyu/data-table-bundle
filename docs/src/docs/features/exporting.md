# Exporting

Data tables can be _exported_ with [exporters](../components/exporters.md).

::: warning OpenSpout exporters need OpenSpout 4
Install it with `composer require openspout/openspout:^4.23`.
OpenSpout 5 isn't supported, so Composer refuses to install it next to this bundle.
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
            'header_row_style' => (new Style())->setFontBold(),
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

## Optimization with Doctrine ORM

The exporting process including all pages of the large datasets can take a very long time.
To optimize this process, when using Doctrine ORM, change the hydration mode to array during the export:

```php
use Doctrine\ORM\AbstractQuery;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(DataTableEvents::PRE_EXPORT, function (DataTableEvent $event) {
            $event->getDataTable()->getQuery()->setHydrationMode(AbstractQuery::HYDRATE_ARRAY);
        });
    }
}
```

This will prevent the Doctrine ORM from hydrating the entities, which is not needed for the export.
Unfortunately, this means each exportable column property path has to be changed to array (wrapped in square brackets):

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
                'export' => [
                    'property_path' => '[id]',
                ],
            ])
        ;
    }
}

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