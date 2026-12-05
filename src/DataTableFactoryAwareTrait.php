<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Kreyu\Bundle\DataTableBundle\Type\DataTableTypeInterface;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/usage
 */
trait DataTableFactoryAwareTrait
{
    protected ?DataTableFactoryInterface $dataTableFactory = null;

    #[Required]
    public function setDataTableFactory(?DataTableFactoryInterface $dataTableFactory): void
    {
        $this->dataTableFactory = $dataTableFactory;
    }

    /**
     * @template TData
     *
     * @param class-string<DataTableTypeInterface<TData>> $type
     * @param array<string, mixed>                        $options
     *
     * @return DataTableInterface<TData>
     */
    protected function createDataTable(string $type, mixed $query = null, array $options = []): DataTableInterface
    {
        if (null === $this->dataTableFactory) {
            throw new LogicException(sprintf(
                'You cannot use "%s()" on a controller without a data table factory.',
                __METHOD__,
            ));
        }

        return $this->dataTableFactory->create($type, $query, $options);
    }

    /**
     * @template TData
     *
     * @param class-string<DataTableTypeInterface<TData>> $type
     * @param array<string, mixed>                        $options
     *
     * @return DataTableInterface<TData>
     */
    protected function createNamedDataTable(
        string $name,
        string $type,
        mixed $query = null,
        array $options = [],
    ): DataTableInterface {
        if (null === $this->dataTableFactory) {
            throw new LogicException(sprintf(
                'You cannot use "%s()" on a controller without a data table factory.',
                __METHOD__,
            ));
        }

        return $this->dataTableFactory->createNamed($name, $type, $query, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function createDataTableBuilder(mixed $query = null, array $options = []): DataTableBuilderInterface
    {
        if (null === $this->dataTableFactory) {
            throw new LogicException(sprintf(
                'You cannot use "%s()" on a controller without a data table factory.',
                __METHOD__,
            ));
        }

        return $this->dataTableFactory->createBuilder(DataTableType::class, $query, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function createNamedDataTableBuilder(
        string $name,
        mixed $query = null,
        array $options = [],
    ): DataTableBuilderInterface {
        if (null === $this->dataTableFactory) {
            throw new LogicException(sprintf(
                'You cannot use "%s()" on a controller without a data table factory.',
                __METHOD__,
            ));
        }

        return $this->dataTableFactory->createNamedBuilder($name, DataTableType::class, $query, $options);
    }
}
