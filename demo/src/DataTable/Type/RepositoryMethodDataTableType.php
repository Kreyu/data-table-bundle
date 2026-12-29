<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Column\PriceColumnType;
use App\Enum\ProductStatus;
use App\Repository\ProductRepository;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateTimeColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\EnumColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\SearchFilterType;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RepositoryMethodDataTableType extends AbstractDataTableType
{
    public function __construct(
        private readonly ProductRepository $productRepository,
    ) {}

    public function createDefaultQuery(array $options): \Closure
    {
        return $this->productRepository->findPage(...);
    }

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class, ['sort' => 'product.name'])
            ->addColumn('code', CodeColumnType::class, ['sort' => 'product.code'])
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
                'sort' => 'category.name',
            ])
            ->addColumn('status', EnumColumnType::class)
            ->addColumn('price', PriceColumnType::class, ['sort' => 'product.priceCents'])
            ->addColumn('updatedAt', DateTimeColumnType::class, ['sort' => 'product.updatedAt'])
            ->addFilter('search', SearchFilterType::class)
            ->addFilter('status', FilterType::class, [
                'form_type' => EnumType::class,
                'form_options' => [
                    'class' => ProductStatus::class,
                    'placeholder' => 'product.filter.any_status',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('filtration_enabled', true);
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
