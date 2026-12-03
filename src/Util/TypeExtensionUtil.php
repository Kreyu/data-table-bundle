<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Util;

/**
 * @internal
 */
final class TypeExtensionUtil
{
    /**
     * @template T
     *
     * @param iterable<T> $typeExtensions
     * @param \Closure(T): string $getTypeExtensionClass
     *
     * @return array<string, list<T>>
     */
    public static function groupByExtendedType(iterable $typeExtensions, \Closure $getTypeExtensionClass): array
    {
        $groups = [];

        foreach ($typeExtensions as $typeExtension) {
            /** @var callable(): iterable<string> $getExtendedTypes */
            $getExtendedTypes = [$getTypeExtensionClass($typeExtension), 'getExtendedTypes'];

            foreach ($getExtendedTypes() as $extendedType) {
                $groups[$extendedType][] = $typeExtension;
            }
        }

        return $groups;
    }
}
