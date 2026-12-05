<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

use Kreyu\Bundle\DataTableBundle\Type\DataTableTypeInterface;

interface DataTableFactoryInterface
{
    /**
     * @template TData
     *
     * @param class-string<DataTableTypeInterface<TData>> $type
     * @param array<string, mixed>                        $options
     *
     * @return DataTableInterface<TData>
     */
    public function create(string $type, mixed $data = null, array $options = []): DataTableInterface;

    /**
     * @template TData
     *
     * @param class-string<DataTableTypeInterface<TData>> $type
     * @param array<string, mixed>                        $options
     *
     * @return DataTableInterface<TData>
     */
    public function createNamed(
        string $name,
        string $type,
        mixed $data = null,
        array $options = [],
    ): DataTableInterface;

    /**
     * @template TData
     *
     * @param class-string<DataTableTypeInterface<TData>> $type
     * @param array<string, mixed>                        $options
     *
     * @return DataTableBuilderInterface<TData>
     */
    public function createBuilder(string $type, mixed $data = null, array $options = []): DataTableBuilderInterface;

    /**
     * @template TData
     *
     * @param class-string<DataTableTypeInterface<TData>> $type
     * @param array<string, mixed>                        $options
     *
     * @return DataTableBuilderInterface<TData>
     */
    public function createNamedBuilder(
        string $name,
        string $type,
        mixed $data = null,
        array $options = [],
    ): DataTableBuilderInterface;
}
