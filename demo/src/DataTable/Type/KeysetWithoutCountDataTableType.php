<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\PriceColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateTimeColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Keyset pagination without the COUNT query: previous and next only, newest update first.
 */
class KeysetWithoutCountDataTableType extends AbstractDataTableType
{
    private const array KEYSET = ['updatedAt', 'id'];

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('id', NumberColumnType::class, ['label' => '#', 'sort' => true])
            ->addColumn('name', TextColumnType::class, ['sort' => true])
            ->addColumn('price', PriceColumnType::class, ['sort' => 'product.priceCents'])
            ->addColumn('updatedAt', DateTimeColumnType::class, [
                'label' => 'product.field.updated_at',
                'format' => 'Y-m-d H:i',
                'sort' => true,
            ])
            ->setDefaultSortingData(new SortingData([new SortingColumnData('updatedAt', 'desc')]))
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'keyset' => self::KEYSET,
            'keyset_without_count' => true,
        ]);
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
