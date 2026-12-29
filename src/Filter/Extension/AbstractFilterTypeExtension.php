<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Filter\Extension;

use Kreyu\Bundle\DataTableBundle\Filter\FilterBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/components/filters
 */
abstract class AbstractFilterTypeExtension implements FilterTypeExtensionInterface
{
    public function buildFilter(FilterBuilderInterface $builder, array $options): void {}

    public function buildView(FilterView $view, FilterInterface $filter, array $options): void {}

    public function configureOptions(OptionsResolver $resolver): void {}
}
