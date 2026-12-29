<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Filter\CategoryFilterType;
use App\DataTable\Filter\ProductStatusFilterType;
use App\Repository\ProductRepository;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\BooleanFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DateRangeFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\NumericFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\BooleanColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateTimeColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\EnumColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class FilteringDataTableType extends AbstractDataTableType
{
    private const string USER_TIMEZONE = 'America/New_York';

    public function __construct(
        private readonly ProductRepository $productRepository,
    ) {}

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class, [
                'filter' => StringFilterType::class,
                'filter_options' => [
                    'operator_selectable' => true,
                ],
            ])
            ->addColumn('code', CodeColumnType::class)
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
            ])
            ->addColumn('status', EnumColumnType::class, [
                'filter' => ProductStatusFilterType::class,
            ])
            ->addColumn('stock', NumberColumnType::class)
            ->addColumn('active', BooleanColumnType::class)
            ->addColumn('updatedAt', DateTimeColumnType::class, [
                'format' => 'Y-m-d H:i',
                'timezone' => self::USER_TIMEZONE,
            ])
            ->addFilter('category', CategoryFilterType::class)
            ->addFilter('updatedAt', DateRangeFilterType::class, [
                'form_options' => [
                    'view_timezone' => self::USER_TIMEZONE,
                ],
            ])
            ->addFilter('active', BooleanFilterType::class)
            ->addFilter('stock', NumericFilterType::class, [
                'operator_selectable' => true,
                'default_operator' => Operator::GreaterThanEquals,
                'form_options' => [
                    'constraints' => [new PositiveOrZero()],
                ],
            ])
            ->addFilter('code', StringFilterType::class, [
                'default_operator' => Operator::StartsWith,
            ])
            ->setSearchHandler($this->search(...))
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

    private function search(DoctrineOrmProxyQueryInterface $query, string $search): void
    {
        $parameterName = 'search_'.$query->getUniqueParameterId();

        $this->productRepository->addSearchCondition($query->getQueryBuilder(), $search, $parameterName);
    }
}
