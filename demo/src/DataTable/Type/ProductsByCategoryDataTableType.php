<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use Kreyu\Bundle\DataTableBundle\Column\Type\EnumColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\MoneyColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Rows grouped by category, with a header row above each group.
 */
class ProductsByCategoryDataTableType extends AbstractDataTableType
{
    public const string NAME = 'products_by_category';

    private const array PER_PAGE_CHOICES = [25, 50, 100];

    private const int DEFAULT_PER_PAGE = 50;

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class, ['sort' => true])
            ->addColumn('code', TextColumnType::class, ['sort' => true])
            ->addColumn('status', EnumColumnType::class, ['sort' => true])
            ->addColumn('stock', NumberColumnType::class, ['sort' => true])
            ->addColumn('price', MoneyColumnType::class, [
                'property_path' => 'priceCents',
                'sort' => 'product.priceCents',
                'currency' => 'EUR',
                'divisor' => 100,
            ])
            ->setDefaultPaginationData(new PaginationData(page: 1, perPage: self::DEFAULT_PER_PAGE))
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'title' => 'product.by_category_table.title',
            'group_by' => 'category.name',
            'per_page_choices' => self::PER_PAGE_CHOICES,
        ]);
    }
}
