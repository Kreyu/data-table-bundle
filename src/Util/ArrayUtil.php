<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Util;

use JetBrains\PhpStorm\Pure;

/**
 * @internal
 */
class ArrayUtil
{
    /**
     * @template TValue
     * @template TMapKey of array-key
     * @template TMapValue
     *
     * @param callable(TValue): array<TMapKey, TMapValue> $callback
     * @param array<TValue>                               $array
     *
     * @return array<TMapKey, TMapValue>
     */
    public static function mapWithKeys(callable $callback, array $array): array
    {
        $data = [];

        foreach ($array as $value) {
            foreach ($callback($value) as $mapKey => $mapValue) {
                $data[$mapKey] = $mapValue;
            }
        }

        return $data;
    }

    #[Pure]
    public static function ksort(array $array, int $flags = SORT_REGULAR): array
    {
        $copy = $array;

        ksort($copy, $flags);

        return $copy;
    }
}
