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
use App\Repository\ProductRepository;
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\ColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\EnumColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Products with a stock field in each row, rendered from the "stock_form" option, and a delete action that posts its own form.
 */
class FormFieldsDataTableType extends AbstractDataTableType
{
    public function __construct(
        private readonly ProductRepository $productRepository,
    ) {}

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        /** @var Theme $theme */
        $theme = $options['theme'];

        /** @var Feature $feature */
        $feature = $options['feature'];

        $builder
            ->addColumn('name', TextColumnType::class, ['sort' => true])
            ->addColumn('code', CodeColumnType::class)
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
            ])
            ->addColumn('status', EnumColumnType::class)
            ->addColumn('price', PriceColumnType::class, ['sort' => 'product.priceCents'])
            ->addColumn('stock', ColumnType::class, [
                'template' => 'data_table/column/stock_field.html.twig',
                'value_attr' => ['form' => 'products-form', 'class' => $theme->getInputClass()],
            ])
            ->addFilter('category', CategoryFilterType::class)
            ->addFilter('status', ProductStatusFilterType::class)
            ->setSearchHandler($this->search(...))
            ->addRowAction('delete', FormActionType::class, [
                'label' => 'product.action.delete',
                'icon' => $theme->getIconName('trash', 'trash'),
                'method' => 'POST',
                'route' => 'product_delete',
                'route_params' => static fn (Product $product): array => [
                    'theme' => $theme->value,
                    'feature' => $feature->value,
                    'id' => $product->getId(),
                ],
                'csrf_token_id' => static fn (Product $product): string => 'delete-product-'.$product->getId(),
                'variant' => 'destructive',
                'confirmation' => [
                    'label_title' => new TranslatableMessage('product.confirmation.delete.title'),
                    'label_description' => new TranslatableMessage('product.confirmation.delete.description'),
                    'label_confirm' => new TranslatableMessage('product.confirmation.delete.confirm'),
                    'type' => 'danger',
                ],
            ])
        ;
    }

    public function buildView(DataTableView $view, DataTableInterface $dataTable, array $options): void
    {
        /** @var FormInterface $stockForm */
        $stockForm = $options['stock_form'];

        $view->vars['stock_form'] = $stockForm->createView();
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->define('stock_form')
            ->required()
            ->allowedTypes(FormInterface::class)
        ;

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
