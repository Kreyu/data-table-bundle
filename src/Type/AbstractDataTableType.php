<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Type;

use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Util\StringUtil;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @template TData = mixed
 *
 * @implements DataTableTypeInterface<TData>
 */
abstract class AbstractDataTableType implements DataTableTypeInterface
{
    /**
     * @param DataTableBuilderInterface<TData> $builder
     * @param array<string, mixed>             $options
     */
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void {}

    /**
     * @param DataTableView<TData>      $view
     * @param DataTableInterface<TData> $dataTable
     * @param array<string, mixed>      $options
     */
    public function buildView(DataTableView $view, DataTableInterface $dataTable, array $options): void {}

    /**
     * @param DataTableView<TData>      $view
     * @param DataTableInterface<TData> $dataTable
     * @param array<string, mixed>      $options
     */
    public function buildExportView(DataTableView $view, DataTableInterface $dataTable, array $options): void {}

    public function configureOptions(OptionsResolver $resolver): void {}

    public function createDefaultQuery(array $options): mixed
    {
        return null;
    }

    public function getName(): string
    {
        return StringUtil::fqcnToShortName(static::class, ['DataTableType', 'Type']) ?? '';
    }

    public function getParent(): string
    {
        return DataTableType::class;
    }
}
