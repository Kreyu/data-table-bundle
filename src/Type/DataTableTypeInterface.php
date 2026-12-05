<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Type;

use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @template TData = mixed
 */
interface DataTableTypeInterface
{
    /**
     * @param DataTableBuilderInterface<TData> $builder
     * @param array<string, mixed>             $options
     */
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void;

    /**
     * @param DataTableView<TData>      $view
     * @param DataTableInterface<TData> $dataTable
     * @param array<string, mixed>      $options
     */
    public function buildView(DataTableView $view, DataTableInterface $dataTable, array $options): void;

    /**
     * @param DataTableView<TData>      $view
     * @param DataTableInterface<TData> $dataTable
     * @param array<string, mixed>      $options
     */
    public function buildExportView(DataTableView $view, DataTableInterface $dataTable, array $options): void;

    public function configureOptions(OptionsResolver $resolver): void;

    /**
     * @param array<string, mixed> $options
     */
    public function createDefaultQuery(array $options): mixed;

    public function getName(): string;

    /**
     * @return class-string<DataTableTypeInterface>|null
     */
    public function getParent(): ?string;
}
