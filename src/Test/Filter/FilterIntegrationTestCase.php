<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Test\Filter;

use Kreyu\Bundle\DataTableBundle\Filter\Extension\FilterTypeExtensionInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterFactory;
use Kreyu\Bundle\DataTableBundle\Filter\FilterRegistry;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterTypeInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Type\ResolvedFilterTypeFactory;
use Kreyu\Bundle\DataTableBundle\Test\TypeRegistryArguments;
use PHPUnit\Framework\TestCase;

abstract class FilterIntegrationTestCase extends TestCase
{
    protected FilterRegistry $registry;
    protected FilterFactory $factory;

    protected function setUp(): void
    {
        $this->registry = new FilterRegistry(
            types: TypeRegistryArguments::createTypes($this->getTypes()),
            typeExtensions: TypeRegistryArguments::createTypeExtensions($this->getTypeExtensions()),
            resolvedTypeFactory: new ResolvedFilterTypeFactory(),
        );

        $this->factory = new FilterFactory($this->registry);
    }

    protected function getExtensions(): array
    {
        return [];
    }

    /**
     * @return array<FilterTypeExtensionInterface>
     */
    protected function getTypeExtensions(): array
    {
        return [];
    }

    /**
     * @return array<FilterTypeInterface>
     */
    protected function getTypes(): array
    {
        return [];
    }
}
