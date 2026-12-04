<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Column\PriceColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

/**
 * Pages loaded by offset, with page numbers and a per-page select.
 */
class PaginationDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('id', NumberColumnType::class, ['label' => '#'])
            ->addColumn('name', TextColumnType::class)
            ->addColumn('code', CodeColumnType::class)
            ->addColumn('price', PriceColumnType::class)
        ;
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
