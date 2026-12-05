<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Column\PriceColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class SortingDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class, ['sort' => true])
            ->addColumn('code', CodeColumnType::class, ['sort' => true])
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
                'sort' => 'category.name',
            ])
            ->addColumn('price', PriceColumnType::class, ['sort' => 'product.priceCents'])
            ->addColumn('stock', NumberColumnType::class, ['sort' => true])
            ->setDefaultSortingData(new SortingData([new SortingColumnData('name', 'asc')]))
        ;
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
