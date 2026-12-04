<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Column\PriceColumnType;
use Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type\CsvExporterType;
use Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type\XlsxExporterType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Exports the exportable columns to CSV or XLSX, the current page or all of them.
 */
class ExportingDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class, ['export' => true])
            ->addColumn('code', CodeColumnType::class, ['export' => true])
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
                'export' => true,
            ])
            ->addColumn('price', PriceColumnType::class, ['export' => true])
            ->addColumn('stock', NumberColumnType::class, ['export' => true])
            ->addExporter('csv', CsvExporterType::class, ['label' => 'CSV'])
            ->addExporter('xlsx', XlsxExporterType::class, ['label' => 'Excel (XLSX)'])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('exporting_enabled', true);
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
