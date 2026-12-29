<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Column\PriceColumnType;
use App\DataTable\Feature;
use App\DataTable\Filter\CategoryFilterType;
use App\DataTable\Filter\ProductStatusFilterType;
use App\DataTable\Theme;
use App\Entity\Product;
use App\Enum\ProductStatus;
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;
use Kreyu\Bundle\DataTableBundle\Column\Type\EnumColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Translation\TranslatableMessage;

class ActionsDataTableType extends AbstractDataTableType
{
    private const string DOCUMENTATION_URL = 'https://data-table-bundle.swroblewski.pl/';

    private const string PAGE_ROUTE = 'feature';

    private const int FIRST_PAGE = 1;

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        /** @var Theme $theme */
        $theme = $options['theme'];

        /** @var Feature $feature */
        $feature = $options['feature'];

        $pageRouteParams = ['theme' => $theme->value, 'feature' => $feature->value];

        $builder
            ->addColumn('name', TextColumnType::class)
            ->addColumn('code', CodeColumnType::class)
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
            ])
            ->addColumn('status', EnumColumnType::class)
            ->addColumn('price', PriceColumnType::class)
            ->addFilter('category', CategoryFilterType::class)
            ->addFilter('status', ProductStatusFilterType::class)
        ;

        $this->addGlobalActions($builder, $theme);
        $this->addBatchActions($builder, $theme, $pageRouteParams);
        $this->addRowActions($builder, $theme, $pageRouteParams);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('filtration_enabled', true);
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }

    private function addGlobalActions(DataTableBuilderInterface $builder, Theme $theme): void
    {
        $builder->addAction('documentation', LinkActionType::class, [
            'label' => 'product.action.documentation',
            'icon' => $theme->getIconName('book', 'book'),
            'href' => self::DOCUMENTATION_URL,
            'target' => '_blank',
        ]);
    }

    /**
     * @param array{theme: string, feature: string} $pageRouteParams
     */
    private function addBatchActions(DataTableBuilderInterface $builder, Theme $theme, array $pageRouteParams): void
    {
        $createRouteParams = static fn (array $query): array => [...$query, ...$pageRouteParams];

        $builder
            ->addBatchAction('compare', ModalActionType::class, [
                'label' => 'product.action.compare_selected',
                'icon' => $theme->getIconName('layout-split', 'layout-columns'),
                'route' => 'product_compare',
                'route_params' => ['theme' => $theme->value],
                'size' => 'lg',
            ])
            ->addBatchAction('archive', FormActionType::class, [
                'label' => 'product.action.archive_selected',
                'icon' => $theme->getIconName('archive', 'archive'),
                'route' => 'products_archive',
                'route_params' => $createRouteParams,
                'csrf_token_id' => 'archive-products',
                'variant' => 'destructive',
                'confirmation' => [
                    'label_title' => new TranslatableMessage('product.confirmation.archive_selected.title'),
                    'label_description' => new TranslatableMessage('product.confirmation.archive_selected.description'),
                    'label_confirm' => new TranslatableMessage('product.confirmation.archive_selected.confirm'),
                    'type' => 'danger',
                ],
            ])
            ->addBatchAction('more', DropdownActionType::class, [
                'label' => 'product.action.more',
                'icon' => $theme->getIconName('three-dots', 'dots'),
                'actions' => static function () use ($builder, $createRouteParams): iterable {
                    yield $builder->createBatchAction('listByLink', LinkDropdownItemActionType::class, [
                        'label' => 'product.action.list_selected',
                        'route' => 'products_selected',
                        'route_params' => $createRouteParams,
                    ]);

                    yield $builder->createBatchAction('listByForm', FormActionType::class, [
                        'label' => 'product.action.list_selected_by_post',
                        'route' => 'products_selected',
                        'route_params' => $createRouteParams,
                        'method' => 'POST',
                        'attr' => ['data-turbo' => 'false'],
                        'variant' => 'link',
                    ]);
                },
            ])
        ;
    }

    /**
     * @param array{theme: string, feature: string} $pageRouteParams
     */
    private function addRowActions(DataTableBuilderInterface $builder, Theme $theme, array $pageRouteParams): void
    {
        $builder
            ->addRowAction('details', ModalActionType::class, [
                'label' => 'product.action.details',
                'icon' => $theme->getIconName('eye', 'eye'),
                'icon_only' => true,
                'size' => 'lg',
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
                'route' => 'product_archive',
                'route_params' => static fn (Product $product): array => [
                    ...$pageRouteParams,
                    'id' => $product->getId(),
                ],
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
                        'route' => self::PAGE_ROUTE,
                        'route_params' => $this->createFilteredPageRouteParams(
                            $builder,
                            $pageRouteParams,
                            'category',
                            static fn (Product $product): string => (string) $product->getCategory()->getId(),
                        ),
                    ]),
                    $builder->createRowAction('sameStatus', LinkDropdownItemActionType::class, [
                        'label' => 'product.action.same_status',
                        'route' => self::PAGE_ROUTE,
                        'route_params' => $this->createFilteredPageRouteParams(
                            $builder,
                            $pageRouteParams,
                            'status',
                            static fn (Product $product): string => $product->getStatus()->value,
                        ),
                    ]),
                ],
            ])
        ;
    }

    /**
     * @param array{theme: string, feature: string} $pageRouteParams
     * @param \Closure(Product): string             $readFilterValue
     *
     * @return \Closure(Product, array<string, mixed>): array<string, mixed>
     */
    private function createFilteredPageRouteParams(
        DataTableBuilderInterface $builder,
        array $pageRouteParams,
        string $filterName,
        \Closure $readFilterValue,
    ): \Closure {
        $filtrationParameter = $builder->getFiltrationParameterName();
        $pageParameter = $builder->getPageParameterName();

        return static fn (Product $product, array $query): array => [
            ...$query,
            ...$pageRouteParams,
            $pageParameter => self::FIRST_PAGE,
            $filtrationParameter => [
                ...($query[$filtrationParameter] ?? []),
                $filterName => ['value' => $readFilterValue($product)],
            ],
        ];
    }
}
