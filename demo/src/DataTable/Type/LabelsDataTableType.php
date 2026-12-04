<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Column\CodeColumnType;
use App\DataTable\Column\PriceColumnType;
use App\DataTable\TranslationKeyLabelStrategy;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * No column sets a label: the label strategy reads each one from the translation catalog.
 */
class LabelsDataTableType extends AbstractDataTableType
{
    public function __construct(
        private readonly TranslationKeyLabelStrategy $labelStrategy,
    ) {}

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addColumn('name', TextColumnType::class)
            ->addColumn('sku', CodeColumnType::class)
            ->addColumn('price', PriceColumnType::class)
            ->addColumn('weight', NumberColumnType::class)
            ->addColumn('createdOn', DateColumnType::class, [
                'format' => 'Y-m-d',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('label_strategy', $this->labelStrategy);
    }

    public function getParent(): string
    {
        return ProductDataTableType::class;
    }
}
