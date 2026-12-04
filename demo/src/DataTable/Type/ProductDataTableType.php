<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Theme;
use App\Entity\Category;
use App\Entity\Product;
use App\Enum\ProductStatus;
use App\Repository\ProductRepository;
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\RowDetailsActionType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\BooleanFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DateRangeFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\EntityFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\NumericFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type\CsvExporterType;
use Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type\XlsxExporterType;
use Kreyu\Bundle\DataTableBundle\Column\Type\BooleanColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\CollectionColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\ColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DatePeriodColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateTimeColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\EnumColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\HtmlColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\IconColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\LinkColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\MoneyColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TemplateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Every built-in column type, header and panel filters, global search, every action type,
 * batch actions, lazy row details, CSV and XLSX export, personalization, two column visibility groups and keyset pagination.
 */
class ProductDataTableType extends AbstractDataTableType
{
    public const string NAME = 'products';

    private const array PER_PAGE_CHOICES = [10, 25, 50, 100];

    private const int DEFAULT_PER_PAGE = 25;

    private const string GROUP_OVERVIEW = 'overview';

    private const string GROUP_DETAILS = 'details';

    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        /** @var Theme $theme */
        $theme = $options['theme'];

        $this->addColumns($builder, $theme);
        $this->addFilters($builder);
        $this->addActions($builder, $theme);

        $builder
            ->setSearchHandler($this->search(...))
            ->addExporter('csv', CsvExporterType::class, ['label' => 'CSV'])
            ->addExporter('xlsx', XlsxExporterType::class, ['label' => 'Excel (XLSX)'])
            ->setDefaultSortingData(new SortingData([new SortingColumnData('id', 'desc')]))
            ->setDefaultPaginationData(new PaginationData(page: 1, perPage: self::DEFAULT_PER_PAGE))
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->define('theme')
            ->required()
            ->allowedTypes(Theme::class)
        ;

        $resolver->setDefaults([
            'title' => 'product.table.title',
            'filtration_enabled' => true,
            'sorting_enabled' => true,
            'pagination_enabled' => true,
            'personalization_enabled' => true,
            'exporting_enabled' => true,
            'per_page_choices' => self::PER_PAGE_CHOICES,
            'keyset' => true,
            'row_details' => [
                'url' => fn (Product $product): string => $this->urlGenerator->generate('product_preview', [
                    'id' => $product->getId(),
                ]),
            ],
            'column_visibility_groups' => [
                self::GROUP_OVERVIEW => 'product.column_group.overview',
                self::GROUP_DETAILS => 'product.column_group.details',
            ],
        ]);
    }

    private function addColumns(DataTableBuilderInterface $builder, Theme $theme): void
    {
        $builder
            ->addColumn('id', NumberColumnType::class, [
                'label' => '#',
                'sort' => true,
                'export' => true,
            ])
            ->addColumn('name', TextColumnType::class, [
                'sort' => true,
                'export' => true,
                'filter' => StringFilterType::class,
                'filter_options' => [
                    'operator_selectable' => true,
                ],
            ])
            ->addColumn('code', ColumnType::class, [
                'label' => 'product.field.code',
                'sort' => true,
                'export' => true,
                'value_attr' => ['class' => 'demo-nowrap'],
            ])
            ->addColumn('sku', TemplateColumnType::class, [
                'label' => 'product.field.sku',
                'property_path' => 'code',
                'template_path' => 'data_table/sku.html.twig',
                'template_vars' => static fn (string $code): array => ['code' => $code],
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
                'sort' => 'category.name',
                'export' => true,
                'column_visibility_groups' => [self::GROUP_OVERVIEW],
            ])
            ->addColumn('status', EnumColumnType::class, [
                'sort' => true,
                'export' => true,
                'filter' => StringFilterType::class,
                'filter_options' => [
                    'form_type' => EnumType::class,
                    'form_options' => [
                        'class' => ProductStatus::class,
                        'placeholder' => 'product.filter.any_status',
                        'required' => false,
                    ],
                    'default_operator' => Operator::Equals,
                    'supported_operators' => [Operator::Equals],
                    'active_filter_formatter' => static fn (FilterData $data): string => self::formatStatus(
                        $data->getValue(),
                    ),
                ],
            ])
            ->addColumn('price', MoneyColumnType::class, [
                'property_path' => 'priceCents',
                'sort' => 'product.priceCents',
                'export' => true,
                'currency' => 'EUR',
                'divisor' => 100,
            ])
            ->addColumn('stock', NumberColumnType::class, [
                'sort' => true,
                'export' => true,
                'column_visibility_groups' => [self::GROUP_OVERVIEW],
            ])
            ->addColumn('weight', NumberColumnType::class, [
                'label' => 'product.field.weight',
                'sort' => true,
                'export' => true,
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
            ->addColumn('active', BooleanColumnType::class, [
                'sort' => true,
                'export' => true,
                'column_visibility_groups' => [self::GROUP_OVERVIEW],
            ])
            ->addColumn('featured', IconColumnType::class, [
                'icon' => static fn (bool $featured): string => $featured
                    ? $theme->getIconName('star-fill', 'star-filled')
                    : $theme->getIconName('star', 'star'),
                'column_visibility_groups' => [self::GROUP_OVERVIEW],
            ])
            ->addColumn('description', TextColumnType::class, [
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
            ->addColumn('website', LinkColumnType::class, [
                'href' => static fn (string $website): string => $website,
                'target' => '_blank',
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
            ->addColumn('notes', HtmlColumnType::class, [
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
            ->addColumn('createdOn', DateColumnType::class, [
                'label' => 'product.field.created_on',
                'format' => 'Y-m-d',
                'sort' => true,
                'export' => true,
                'filter' => DateRangeFilterType::class,
                'column_visibility_groups' => [self::GROUP_OVERVIEW],
            ])
            ->addColumn('updatedAt', DateTimeColumnType::class, [
                'label' => 'product.field.updated_at',
                'format' => 'Y-m-d H:i',
                'sort' => true,
                'export' => true,
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
            ->addColumn('availability', DatePeriodColumnType::class, [
                'format' => 'Y-m-d',
                'separator' => ' to ',
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
            ->addColumn('tags', CollectionColumnType::class, [
                'entry_type' => TextColumnType::class,
                'separator' => ', ',
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
        ;
    }

    private function addFilters(DataTableBuilderInterface $builder): void
    {
        $builder
            ->addFilter('category', EntityFilterType::class, [
                'form_options' => [
                    'class' => Category::class,
                    'choice_label' => 'name',
                ],
                'choice_label' => 'name',
            ])
            ->addFilter('active', BooleanFilterType::class)
            ->addFilter('stock', NumericFilterType::class, [
                'operator_selectable' => true,
                'default_operator' => Operator::GreaterThanEquals,
            ])
            ->addFilter('code', StringFilterType::class, [
                'default_operator' => Operator::StartsWith,
            ])
        ;
    }

    private function addActions(DataTableBuilderInterface $builder, Theme $theme): void
    {
        $builder
            ->addAction('documentation', LinkActionType::class, [
                'label' => 'product.action.documentation',
                'icon' => $theme->getIconName('book', 'book'),
                'href' => 'https://data-table-bundle.swroblewski.pl/',
                'target' => '_blank',
            ])
            ->addBatchAction('compare', ModalActionType::class, [
                'label' => 'product.action.compare_selected',
                'icon' => $theme->getIconName('layout-split', 'layout-columns'),
                'route' => 'product_compare',
                'route_params' => ['theme' => $theme->value],
            ])
            ->addBatchAction('archive', FormActionType::class, [
                'label' => 'product.action.archive_selected',
                'icon' => $theme->getIconName('archive', 'archive'),
                'method' => 'POST',
                'action' => $this->urlGenerator->generate('products_archive', ['theme' => $theme->value]),
                'csrf_token_id' => 'archive-products',
                'variant' => 'destructive',
                'confirmation' => [
                    'label_title' => new TranslatableMessage('product.confirmation.archive_selected.title'),
                    'label_description' => new TranslatableMessage('product.confirmation.archive_selected.description'),
                    'label_confirm' => new TranslatableMessage('product.confirmation.archive_selected.confirm'),
                    'type' => 'danger',
                ],
            ])
            ->addRowAction('preview', RowDetailsActionType::class, [
                'label' => 'product.action.preview',
                'icon' => $theme->getIconName('chevron-down', 'chevron-down'),
            ])
            ->addRowAction('details', ModalActionType::class, [
                'label' => 'product.action.details',
                'icon' => $theme->getIconName('eye', 'eye'),
                'route' => 'product_details',
                'route_params' => static fn (Product $product): array => [
                    'theme' => $theme->value,
                    'id' => $product->getId(),
                ],
            ])
            ->addRowAction('website', ButtonActionType::class, [
                'label' => 'product.action.website',
                'icon' => $theme->getIconName('box-arrow-up-right', 'external-link'),
                'href' => static fn (Product $product): string => $product->getWebsite(),
                'target' => '_blank',
                'confirmation' => [
                    'label_title' => new TranslatableMessage('product.confirmation.open_website.title'),
                    'label_description' => new TranslatableMessage('product.confirmation.open_website.description'),
                    'label_confirm' => new TranslatableMessage('product.confirmation.open_website.confirm'),
                    'type' => 'info',
                ],
            ])
            ->addRowAction('archive', FormActionType::class, [
                'label' => 'product.action.archive',
                'icon' => $theme->getIconName('archive', 'archive'),
                'method' => 'POST',
                'action' => fn (Product $product): string => $this->urlGenerator->generate('product_archive', [
                    'theme' => $theme->value,
                    'id' => $product->getId(),
                ]),
                'csrf_token_id' => static fn (Product $product): string => 'archive-product-'.$product->getId(),
                'variant' => 'destructive',
                'visible' => static fn (Product $product): bool => $product->getStatus() !== ProductStatus::Archived,
                'confirmation' => [
                    'label_title' => new TranslatableMessage('product.confirmation.archive.title'),
                    'label_description' => new TranslatableMessage('product.confirmation.archive.description'),
                    'label_confirm' => new TranslatableMessage('product.confirmation.archive.confirm'),
                    'type' => 'danger',
                ],
            ])
            ->addRowAction('more', DropdownActionType::class, [
                'label' => 'product.action.more',
                'icon' => $theme->getIconName('three-dots', 'dots'),
                'actions' => [
                    $builder->createRowAction('sameCategory', LinkDropdownItemActionType::class, [
                        'label' => 'product.action.same_category',
                        'href' => fn (Product $product): string => $this->generateFilteredUrl(
                            $theme,
                            'category',
                            (string) $product->getCategory()->getId(),
                        ),
                    ]),
                    $builder->createRowAction('sameStatus', LinkDropdownItemActionType::class, [
                        'label' => 'product.action.same_status',
                        'href' => fn (Product $product): string => $this->generateFilteredUrl(
                            $theme,
                            'status',
                            $product->getStatus()->value,
                        ),
                    ]),
                ],
            ])
        ;
    }

    private function search(DoctrineOrmProxyQueryInterface $query, string $search): void
    {
        $parameterName = 'search_'.$query->getUniqueParameterId();

        $this->productRepository->addSearchCondition($query->getQueryBuilder(), $search, $parameterName);
    }

    private static function formatStatus(mixed $status): string
    {
        return $status instanceof ProductStatus ? $status->name : '';
    }

    private function generateFilteredUrl(Theme $theme, string $filterName, string $value): string
    {
        return $this->urlGenerator->generate('theme', [
            'theme' => $theme->value,
            'filter_'.self::NAME => [$filterName => ['value' => $value]],
        ]);
    }
}
