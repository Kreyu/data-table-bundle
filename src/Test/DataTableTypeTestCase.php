<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Test;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Type\DataTableTypeInterface;

abstract class DataTableTypeTestCase extends DataTableIntegrationTestCase
{
    /**
     * @return class-string<DataTableTypeInterface>
     */
    abstract protected function getTestedType(): string;

    /**
     * @param array<string, mixed> $options
     * @param mixed                $data    rows, a query or null for the type's default query
     */
    protected function createDataTable(array $options = [], mixed $data = []): DataTableInterface
    {
        return $this->dataTableFactory->create($this->getTestedType(), $data, $options);
    }

    /**
     * @param array<string, mixed> $options
     * @param mixed                $data    rows, a query or null for the type's default query
     */
    protected function createNamedDataTable(string $name, array $options = [], mixed $data = []): DataTableInterface
    {
        return $this->dataTableFactory->createNamed($name, $this->getTestedType(), $data, $options);
    }

    protected function createDataTableView(DataTableInterface $dataTable): DataTableView
    {
        return $dataTable->createView();
    }
}
