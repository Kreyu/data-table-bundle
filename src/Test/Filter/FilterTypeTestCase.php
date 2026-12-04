<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Test\Filter;

use Kreyu\Bundle\DataTableBundle\DataTableFactory;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableRegistry;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterTypeInterface;
use Kreyu\Bundle\DataTableBundle\Query\ArrayProxyQuery;
use Kreyu\Bundle\DataTableBundle\Test\TypeRegistryArguments;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Kreyu\Bundle\DataTableBundle\Type\ResolvedDataTableTypeFactory;
use PHPUnit\Framework\MockObject\MockObject;

abstract class FilterTypeTestCase extends FilterIntegrationTestCase
{
    /**
     * @return class-string<FilterTypeInterface>
     */
    abstract protected function getTestedType(): string;

    protected function createFilter(array $options = []): FilterInterface
    {
        return $this->factory->create($this->getTestedType(), $options)->setDataTable($this->createDataTable());
    }

    protected function createNamedFilter(string $name, array $options = []): FilterInterface
    {
        return $this->factory
            ->createNamed($name, $this->getTestedType(), $options)
            ->setDataTable($this->createDataTable())
        ;
    }

    protected function createDataTable(): DataTableInterface
    {
        $registry = new DataTableRegistry(
            types: TypeRegistryArguments::createTypes([new DataTableType()]),
            typeExtensions: [],
            proxyQueryFactories: [],
            resolvedTypeFactory: new ResolvedDataTableTypeFactory(),
        );

        return (new DataTableFactory($registry))->create(DataTableType::class, new ArrayProxyQuery([]));
    }

    protected function createFilterView(
        FilterInterface $filter,
        ?FilterData $data = null,
        ?DataTableView $parent = null,
    ): FilterView {
        return $filter->createView(
            data: $data ?? $this->createFilterDataMock(),
            parent: $parent ?? $this->createDataTableViewMock(),
        );
    }

    protected function createFilterDataMock(): MockObject&FilterData
    {
        return $this->createMock(FilterData::class);
    }

    protected function createDataTableViewMock(): MockObject&DataTableView
    {
        return $this->createMock(DataTableView::class);
    }
}
