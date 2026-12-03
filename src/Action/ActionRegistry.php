<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action;

use Kreyu\Bundle\DataTableBundle\Action\Extension\ActionTypeExtensionInterface;
use Kreyu\Bundle\DataTableBundle\Action\Type\ActionTypeInterface;
use Kreyu\Bundle\DataTableBundle\Action\Type\ResolvedActionTypeFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Action\Type\ResolvedActionTypeInterface;
use Kreyu\Bundle\DataTableBundle\TypeRegistryTrait;
use Psr\Container\ContainerInterface;

class ActionRegistry implements ActionRegistryInterface
{
    /**
     * @use TypeRegistryTrait<ResolvedActionTypeInterface>
     */
    use TypeRegistryTrait;

    /**
     * @param array<string, iterable<object>> $typeExtensions
     */
    public function __construct(
        ContainerInterface $types,
        array $typeExtensions,
        private readonly ResolvedActionTypeFactoryInterface $resolvedTypeFactory,
    ) {
        $this->types = $types;
        $this->typeExtensions = $typeExtensions;
    }

    public function getType(string $name): ResolvedActionTypeInterface
    {
        return $this->getResolvedType(
            $name,
            'action type',
            ActionTypeInterface::class,
            ActionTypeExtensionInterface::class,
            $this->createResolvedType(...),
        );
    }

    /**
     * @param list<ActionTypeExtensionInterface> $typeExtensions
     */
    private function createResolvedType(ActionTypeInterface $type, array $typeExtensions): ResolvedActionTypeInterface
    {
        $parentType = $type->getParent();

        return $this->resolvedTypeFactory->createResolvedType(
            type: $type,
            typeExtensions: $typeExtensions,
            parent: $parentType ? $this->getType($parentType) : null,
        );
    }
}
