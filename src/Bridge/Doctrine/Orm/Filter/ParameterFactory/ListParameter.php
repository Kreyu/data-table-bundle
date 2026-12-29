<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ParameterFactory;

use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\Query\Parameter;

/**
 * @internal
 *
 * @invariant "LOWER(:names)" is invalid for a list, so each value is bound as its own ListParameter.
 */
final class ListParameter extends Parameter
{
    private const ARRAY_TYPES = [
        ArrayParameterType::INTEGER,
        ArrayParameterType::STRING,
        ArrayParameterType::ASCII,
        ArrayParameterType::BINARY,
    ];

    /**
     * @invariant An array bound with an explicit column type (e.g. "json") is one value, not a list.
     */
    public static function isList(Parameter $parameter): bool
    {
        /** @var mixed $value */
        $value = $parameter->getValue();
        $hasManyValues = is_array($value) || $value instanceof Collection;

        if (!$hasManyValues) {
            return false;
        }

        return !$parameter->typeWasSpecified() || in_array($parameter->getType(), self::ARRAY_TYPES, strict: true);
    }

    /**
     * @return list<self>
     */
    public static function split(Parameter $parameter): array
    {
        $isList = self::isList($parameter);

        if (!$isList) {
            /** @var ParameterType|ArrayParameterType|string|int|null $type */
            $type = $parameter->typeWasSpecified() ? $parameter->getType() : null;

            return [new self($parameter->getName().'_0', $parameter->getValue(), $type)];
        }

        /** @var array<array-key, mixed>|Collection<array-key, mixed> $value */
        $value = $parameter->getValue();
        $items = $value instanceof Collection ? $value->getValues() : array_values($value);

        /** @var ArrayParameterType|null $listType */
        $listType = $parameter->typeWasSpecified() ? $parameter->getType() : null;
        $itemType = $listType === null ? null : ArrayParameterType::toElementParameterType($listType);

        return array_map(
            static fn (int $index, mixed $item): self => new self($parameter->getName().'_'.$index, $item, $itemType),
            array_keys($items),
            $items,
        );
    }
}
