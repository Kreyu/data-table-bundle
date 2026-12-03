<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Test\Exporter;

use Kreyu\Bundle\DataTableBundle\Exporter\ExporterFactory;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterRegistry;
use Kreyu\Bundle\DataTableBundle\Exporter\Extension\ExporterTypeExtensionInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ExporterTypeInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ResolvedExporterTypeFactory;
use Kreyu\Bundle\DataTableBundle\Test\TypeRegistryArguments;
use PHPUnit\Framework\TestCase;

abstract class ExporterIntegrationTestCase extends TestCase
{
    protected ExporterRegistry $registry;
    protected ExporterFactory $factory;

    protected function setUp(): void
    {
        $this->registry = new ExporterRegistry(
            types: TypeRegistryArguments::createTypes($this->getTypes()),
            typeExtensions: TypeRegistryArguments::createTypeExtensions($this->getTypeExtensions()),
            resolvedTypeFactory: new ResolvedExporterTypeFactory(),
        );

        $this->factory = new ExporterFactory($this->registry);
    }

    protected function getExtensions(): array
    {
        return [];
    }

    /**
     * @return array<ExporterTypeExtensionInterface>
     */
    protected function getTypeExtensions(): array
    {
        return [];
    }

    /**
     * @return array<ExporterTypeInterface>
     */
    protected function getTypes(): array
    {
        return [];
    }
}
