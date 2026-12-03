<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column;

use Kreyu\Bundle\DataTableBundle\Column\Extension\ColumnTypeExtensionInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\ColumnTypeInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\ResolvedColumnTypeFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\ResolvedColumnTypeInterface;
use Kreyu\Bundle\DataTableBundle\TypeRegistryTrait;
use Psr\Container\ContainerInterface;

class ColumnRegistry implements ColumnRegistryInterface
{
    /**
     * @use TypeRegistryTrait<ResolvedColumnTypeInterface>
     */
    use TypeRegistryTrait;

    /**
     * @param array<string, iterable<object>> $typeExtensions
     */
    public function __construct(
        ContainerInterface $types,
        array $typeExtensions,
        private readonly ResolvedColumnTypeFactoryInterface $resolvedTypeFactory,
    ) {
        $this->types = $types;
        $this->typeExtensions = $typeExtensions;
    }

    public function getType(string $name): ResolvedColumnTypeInterface
    {
        return $this->getResolvedType(
            $name,
            'column type',
            ColumnTypeInterface::class,
            ColumnTypeExtensionInterface::class,
            $this->createResolvedType(...),
        );
    }

    /**
     * @param list<ColumnTypeExtensionInterface> $typeExtensions
     */
    private function createResolvedType(ColumnTypeInterface $type, array $typeExtensions): ResolvedColumnTypeInterface
    {
        $parentType = $type->getParent();

        return $this->resolvedTypeFactory->createResolvedType(
            type: $type,
            typeExtensions: $typeExtensions,
            parent: $parentType ? $this->getType($parentType) : null,
        );
    }
}
