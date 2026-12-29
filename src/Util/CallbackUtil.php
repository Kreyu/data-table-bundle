<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Util;

/**
 * @internal
 */
final class CallbackUtil
{
    /**
     * @invariant Strings are values: "link" or "file" would call PHP's own functions.
     *
     * @assert-if-true callable $value
     */
    public static function isCallback(mixed $value): bool
    {
        return !is_string($value) && is_callable($value);
    }
}
