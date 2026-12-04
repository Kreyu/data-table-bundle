<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\BooleanColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\CollectionColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Two named sets of columns, "Overview" and "Details"; the name and code columns belong to both.
 */
class ColumnVisibilityGroupsDataTableType extends AbstractDataTableType
{
    private const string GROUP_OVERVIEW = 'overview';

    private const string GROUP_DETAILS = 'details';

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class)
            ->addColumn('code', CodeColumnType::class)
            ->addColumn('category', TextColumnType::class, [
                'property_path' => 'category.name',
                'column_visibility_groups' => [self::GROUP_OVERVIEW],
            ])
            ->addColumn('stock', NumberColumnType::class, [
                'column_visibility_groups' => [self::GROUP_OVERVIEW],
            ])
            ->addColumn('active', BooleanColumnType::class, [
                'column_visibility_groups' => [self::GROUP_OVERVIEW],
            ])
            ->addColumn('weight', NumberColumnType::class, [
                'label' => 'product.field.weight',
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
            ->addColumn('tags', CollectionColumnType::class, [
                'entry_type' => TextColumnType::class,
                'separator' => ', ',
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
            ->addColumn('createdOn', DateColumnType::class, [
                'label' => 'product.field.created_on',
                'format' => 'Y-m-d',
                'column_visibility_groups' => [self::GROUP_DETAILS],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('column_visibility_groups', [
            self::GROUP_OVERVIEW => 'product.column_group.overview',
            self::GROUP_DETAILS => 'product.column_group.details',
        ]);
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
