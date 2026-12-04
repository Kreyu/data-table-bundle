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
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Rows grouped by category: a header row above each group, a footer row with the totals of the whole category below it.
 */
class GroupingDataTableType extends AbstractDataTableType
{
    private const array PER_PAGE_CHOICES = [10, 25, 50, 100];

    private const int DEFAULT_PER_PAGE = 50;

    /**
     * @invariant Extends the page's shipped theme: a theme without "extends" can't override the footer block.
     */
    private const string GROUP_TOTALS_THEME = 'data_table/group_totals/%s.html.twig';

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
            ->setDefaultPaginationData(new PaginationData(page: 1, perPage: self::DEFAULT_PER_PAGE))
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
            'per_page_choices' => self::PER_PAGE_CHOICES,
        ]);

        $resolver->addNormalizer(
            'themes',
            static fn (Options $options, array $themes): array => [
                ...$themes,
                sprintf(self::GROUP_TOTALS_THEME, $options['theme']->value),
            ],
        );
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
