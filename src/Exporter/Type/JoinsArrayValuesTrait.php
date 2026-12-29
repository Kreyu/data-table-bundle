<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Exporter\Type;

use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;

/**
 * @internal
 */
trait JoinsArrayValuesTrait
{
    /**
     * @param array<array-key, mixed> $values
     */
    private function joinArrayValues(array $values): string
    {
        return implode(', ', array_map($this->getJoinableValue(...), $values));
    }

    private function getJoinableValue(mixed $value): \Stringable|bool|float|int|string|null
    {
        if ($value instanceof \Stringable) {
            return $value;
        }

        if ($value === null) {
            return null;
        }

        $isScalar = is_scalar($value);

        if ($isScalar) {
            return $value;
        }

        throw new UnexpectedTypeException($value, 'scalar, \Stringable or null');
    }
}
