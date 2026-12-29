<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory;

final class ValueList implements \Stringable
{
    /**
     * @param list<string|\Stringable> $values
     */
    public function __construct(
        private readonly array $values,
    ) {}

    /**
     * @return list<string|\Stringable>
     */
    public function getValues(): array
    {
        return $this->values;
    }

    public function __toString(): string
    {
        return '('.implode(', ', $this->values).')';
    }
}
