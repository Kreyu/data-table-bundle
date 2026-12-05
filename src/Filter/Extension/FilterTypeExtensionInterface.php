<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Filter\Extension;

use Kreyu\Bundle\DataTableBundle\Filter\FilterBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterTypeInterface;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/components/filters
 */
interface FilterTypeExtensionInterface
{
    /**
     * @deprecated since kreyu/data-table-bundle 0.34, use a filter handler or the PRE_HANDLE / POST_HANDLE events instead. The bundle no longer calls this method.
     */
    public function apply(ProxyQueryInterface $query, FilterData $data, FilterInterface $filter, array $options): void;

    public function buildFilter(FilterBuilderInterface $builder, array $options): void;

    public function buildView(FilterView $view, FilterInterface $filter, array $options): void;

    public function configureOptions(OptionsResolver $resolver): void;

    /**
     * @return iterable<class-string<FilterTypeInterface>>
     */
    public static function getExtendedTypes(): iterable;
}
