<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Added automatically once a batch action exists.
 * Call {@see DataTableBuilderInterface::addBatchAction()} instead of adding it yourself.
 *
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/checkbox
 */
final class CheckboxColumnType extends AbstractColumnType
{
    public function buildHeaderView(ColumnHeaderView $view, ColumnInterface $column, array $options): void
    {
        $view->vars['identifier_name'] = $options['identifier_name'];
    }

    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        $view->vars['identifier_name'] = $options['identifier_name'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', '@KreyuDataTable/column/checkbox.html.twig');

        $resolver
            ->define('identifier_name')
            ->default('id')
            ->allowedTypes('string')
            ->info('The name of the identifier property.')
        ;

        $resolver->setDefaults([
            'label' => '□',
            'property_path' => 'id',
        ]);
    }
}
