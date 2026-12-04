<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Column\PriceColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Users reorder, show and hide the columns; weight and creation date start hidden.
 */
class PersonalizationDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class)
            ->addColumn('code', CodeColumnType::class)
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
            ])
            ->addColumn('price', PriceColumnType::class)
            ->addColumn('stock', NumberColumnType::class)
            ->addColumn('weight', NumberColumnType::class, [
                'label' => 'product.field.weight',
                'visible' => false,
            ])
            ->addColumn('createdOn', DateColumnType::class, [
                'label' => 'product.field.created_on',
                'format' => 'Y-m-d',
                'visible' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('personalization_enabled', true);
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
