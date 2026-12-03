<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Test;

use Kreyu\Bundle\DataTableBundle\Util\TypeExtensionUtil;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;

final class TypeRegistryArguments
{
    /**
     * @param iterable<object> $types
     */
    public static function createTypes(iterable $types): ContainerInterface
    {
        $factories = [];

        foreach ($types as $type) {
            $factories[$type::class] = static fn (): object => $type;
        }

        return new ServiceLocator($factories);
    }

    /**
     * @param iterable<object> $typeExtensions
     *
     * @return array<string, list<object>>
     */
    public static function createTypeExtensions(iterable $typeExtensions): array
    {
        return TypeExtensionUtil::groupByExtendedType(
            $typeExtensions,
            static fn (object $typeExtension): string => $typeExtension::class,
        );
    }
}
