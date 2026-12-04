<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Column\PriceColumnType;
use App\DataTable\Theme;
use App\Entity\Product;
use Kreyu\Bundle\DataTableBundle\Action\Type\RowDetailsActionType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * A toggle on each row opens a details row, loaded from its own URL on the first open.
 */
class RowDetailsDataTableType extends AbstractDataTableType
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        /** @var Theme $theme */
        $theme = $options['theme'];

        $builder
            ->addColumn('name', TextColumnType::class)
            ->addColumn('code', CodeColumnType::class)
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
            ])
            ->addColumn('price', PriceColumnType::class)
            ->addRowAction('preview', RowDetailsActionType::class, [
                'label' => 'product.action.preview',
                'icon' => $theme->getIconName('chevron-down', 'chevron-down'),
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('row_details', [
            'url' => fn (Product $product): string => $this->urlGenerator->generate('product_preview', [
                'id' => $product->getId(),
            ]),
        ]);
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
