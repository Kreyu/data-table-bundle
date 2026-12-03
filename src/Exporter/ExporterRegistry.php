<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Exporter;

use Kreyu\Bundle\DataTableBundle\Exporter\Extension\ExporterTypeExtensionInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ExporterTypeInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ResolvedExporterTypeFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ResolvedExporterTypeInterface;
use Kreyu\Bundle\DataTableBundle\TypeRegistryTrait;
use Psr\Container\ContainerInterface;

class ExporterRegistry implements ExporterRegistryInterface
{
    /**
     * @use TypeRegistryTrait<ResolvedExporterTypeInterface>
     */
    use TypeRegistryTrait;

    /**
     * @param array<string, iterable<object>> $typeExtensions
     */
    public function __construct(
        ContainerInterface $types,
        array $typeExtensions,
        private readonly ResolvedExporterTypeFactoryInterface $resolvedTypeFactory,
    ) {
        $this->types = $types;
        $this->typeExtensions = $typeExtensions;
    }

    public function getType(string $name): ResolvedExporterTypeInterface
    {
        return $this->getResolvedType(
            $name,
            'exporter type',
            ExporterTypeInterface::class,
            ExporterTypeExtensionInterface::class,
            $this->createResolvedType(...),
        );
    }

    /**
     * @param list<ExporterTypeExtensionInterface> $typeExtensions
     */
    private function createResolvedType(
        ExporterTypeInterface $type,
        array $typeExtensions,
    ): ResolvedExporterTypeInterface {
        $parentType = $type->getParent();

        return $this->resolvedTypeFactory->createResolvedType(
            type: $type,
            typeExtensions: $typeExtensions,
            parent: $parentType ? $this->getType($parentType) : null,
        );
    }
}
