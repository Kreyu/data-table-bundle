<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use Kreyu\Bundle\DataTableBundle\Column\Type\DateTimeColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\MoneyColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Keyset pagination without the COUNT query: previous and next only, newest update first.
 */
class RecentProductsDataTableType extends AbstractDataTableType
{
    public const string NAME = 'recent_products';

    private const array PER_PAGE_CHOICES = [10, 25, 50];

    private const int DEFAULT_PER_PAGE = 10;

    private const array KEYSET = ['updatedAt', 'id'];

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('id', NumberColumnType::class, ['label' => '#', 'sort' => true])
            ->addColumn('name', TextColumnType::class, ['sort' => true])
            ->addColumn('code', TextColumnType::class, [
                'label' => 'product.field.code',
                'sort' => true,
            ])
            ->addColumn('price', MoneyColumnType::class, [
                'property_path' => 'priceCents',
                'sort' => 'product.priceCents',
                'currency' => 'EUR',
                'divisor' => 100,
            ])
            ->addColumn('updatedAt', DateTimeColumnType::class, [
                'label' => 'product.field.updated_at',
                'format' => 'Y-m-d H:i',
                'sort' => true,
            ])
            ->setDefaultSortingData(new SortingData([new SortingColumnData('updatedAt', 'desc')]))
            ->setDefaultPaginationData(new PaginationData(page: 1, perPage: self::DEFAULT_PER_PAGE))
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'title' => 'product.recent_table.title',
            'per_page_choices' => self::PER_PAGE_CHOICES,
            'keyset' => self::KEYSET,
            'keyset_without_count' => true,
        ]);
    }
}
