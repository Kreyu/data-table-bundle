<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Filter;

use Kreyu\Bundle\DataTableBundle\Filter\Extension\FilterTypeExtensionInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterTypeInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Type\ResolvedFilterTypeFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Type\ResolvedFilterTypeInterface;
use Kreyu\Bundle\DataTableBundle\TypeRegistryTrait;
use Psr\Container\ContainerInterface;

class FilterRegistry implements FilterRegistryInterface
{
    /**
     * @use TypeRegistryTrait<ResolvedFilterTypeInterface>
     */
    use TypeRegistryTrait;

    /**
     * @param array<string, iterable<object>> $typeExtensions
     */
    public function __construct(
        ContainerInterface $types,
        array $typeExtensions,
        private readonly ResolvedFilterTypeFactoryInterface $resolvedTypeFactory,
    ) {
        $this->types = $types;
        $this->typeExtensions = $typeExtensions;
    }

    public function getType(string $name): ResolvedFilterTypeInterface
    {
        return $this->getResolvedType(
            $name,
            'filter type',
            FilterTypeInterface::class,
            FilterTypeExtensionInterface::class,
            $this->createResolvedType(...),
        );
    }

    /**
     * @param list<FilterTypeExtensionInterface> $typeExtensions
     */
    private function createResolvedType(FilterTypeInterface $type, array $typeExtensions): ResolvedFilterTypeInterface
    {
        $parentType = $type->getParent();

        return $this->resolvedTypeFactory->createResolvedType(
            type: $type,
            typeExtensions: $typeExtensions,
            parent: $parentType ? $this->getType($parentType) : null,
        );
    }
}
