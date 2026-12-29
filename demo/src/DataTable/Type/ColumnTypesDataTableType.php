<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\PriceColumnType;
use App\DataTable\Feature;
use App\DataTable\Theme;
use App\Entity\Product;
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
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TemplateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

class ColumnTypesDataTableType extends AbstractDataTableType
{
    private const string NOWRAP_CLASS = 'demo-nowrap';

    private const string CLAMP_CLASS = 'demo-clamp';

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        /** @var Theme $theme */
        $theme = $options['theme'];

        $builder
            ->addColumn('name', TextColumnType::class, [
                'label' => 'column_type.text',
                'value_attr' => ['class' => self::CLAMP_CLASS],
            ])
            ->addColumn('stock', NumberColumnType::class, [
                'label' => 'column_type.number',
            ])
            ->addColumn('price', PriceColumnType::class, [
                'label' => 'column_type.money',
            ])
            ->addColumn('active', BooleanColumnType::class, [
                'label' => 'column_type.boolean',
            ])
            ->addColumn('website', LinkColumnType::class, [
                'label' => 'column_type.link',
                'property_path' => 'code',
                'href' => static fn (string $code, Product $product): string => $product->getWebsite(),
                'target' => '_blank',
                'value_attr' => ['class' => self::NOWRAP_CLASS],
            ])
            ->addColumn('category', LinkColumnType::class, [
                'label' => 'column_type.link_with_route',
                'property_path' => 'category.name',
                'route' => 'feature',
                'route_params' => ['theme' => $theme->value, 'feature' => Feature::Grouping->value],
            ])
            ->addColumn('createdOn', DateColumnType::class, [
                'label' => 'column_type.date',
                'format' => 'Y-m-d',
                'value_attr' => ['class' => self::NOWRAP_CLASS],
            ])
            ->addColumn('updatedAt', DateTimeColumnType::class, [
                'label' => 'column_type.date_time',
                'format' => 'Y-m-d H:i',
                'value_attr' => ['class' => self::NOWRAP_CLASS],
            ])
            ->addColumn('availability', DatePeriodColumnType::class, [
                'label' => 'column_type.date_period',
                'format' => 'Y-m-d',
                'separator' => ' to ',
                'value_attr' => ['class' => self::NOWRAP_CLASS],
            ])
            ->addColumn('tags', CollectionColumnType::class, [
                'label' => 'column_type.collection',
                'entry_type' => TextColumnType::class,
                'separator' => ', ',
            ])
            ->addColumn('status', EnumColumnType::class, [
                'label' => 'column_type.enum',
            ])
            ->addColumn('sku', TemplateColumnType::class, [
                'label' => 'column_type.template',
                'property_path' => 'code',
                'template_path' => 'data_table/sku.html.twig',
                'template_vars' => static fn (string $code): array => ['code' => $code],
            ])
            ->addColumn('notes', HtmlColumnType::class, [
                'label' => 'column_type.html',
                'value_attr' => ['class' => self::CLAMP_CLASS],
            ])
            ->addColumn('featured', IconColumnType::class, [
                'label' => 'column_type.icon',
                'icon' => static fn (bool $featured): string => $featured
                    ? $theme->getIconName('star-fill', 'star-filled')
                    : $theme->getIconName('star', 'star'),
            ])
            ->addColumn('weight', ColumnType::class, [
                'label' => 'column_type.column',
            ])
            ->addColumn('weightInKilograms', NumberColumnType::class, [
                'label' => 'column_type.custom_template',
                'property_path' => 'weight',
                'template' => 'data_table/column/weight.html.twig',
            ])
        ;
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
