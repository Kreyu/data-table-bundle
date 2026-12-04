<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Column\PriceColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The page renders a placeholder; the table loads in its Turbo frame once it scrolls into view.
 */
class AsyncLoadingDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class, ['sort' => true])
            ->addColumn('code', CodeColumnType::class, ['sort' => true])
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
            ])
            ->addColumn('price', PriceColumnType::class, ['sort' => 'product.priceCents'])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('async', true);
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
