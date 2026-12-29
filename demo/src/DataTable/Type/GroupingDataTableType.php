<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Column\PriceColumnType;
use App\Repository\ProductRepository;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\EnumColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GroupingDataTableType extends AbstractDataTableType
{
    private const string GROUP_TOTALS_THEME = 'data_table/_group_totals.html.twig';

    public function __construct(
        private readonly ProductRepository $productRepository,
    ) {}

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class, ['sort' => true])
            ->addColumn('code', CodeColumnType::class, ['sort' => true])
            ->addColumn('status', EnumColumnType::class, ['sort' => true])
            ->addColumn('stock', NumberColumnType::class, ['sort' => true])
            ->addColumn('price', PriceColumnType::class, ['sort' => 'product.priceCents'])
        ;
    }

    public function buildView(DataTableView $view, DataTableInterface $dataTable, array $options): void
    {
        $query = $dataTable->getQuery();

        if ($query instanceof DoctrineOrmProxyQueryInterface) {
            $view->vars['groupTotals'] = $this->productRepository->sumByCategory($query->getQueryBuilder());
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'group_by' => 'category.name',
            'per_page' => 50,
            'per_page_choices' => [10, 25, 50, 100],
        ]);

        $resolver->addNormalizer(
            'themes',
            static fn (Options $options, array $themes): array => [...$themes, self::GROUP_TOTALS_THEME],
        );
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
