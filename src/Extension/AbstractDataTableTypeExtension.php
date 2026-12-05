<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Extension;

use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/extensibility
 */
abstract class AbstractDataTableTypeExtension implements DataTableTypeExtensionInterface
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void {}

    public function buildView(DataTableView $view, DataTableInterface $dataTable, array $options): void {}

    public function buildExportView(DataTableView $view, DataTableInterface $dataTable, array $options): void {}

    public function configureOptions(OptionsResolver $resolver): void {}
}
