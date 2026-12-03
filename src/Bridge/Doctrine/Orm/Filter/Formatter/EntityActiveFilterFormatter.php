<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Formatter;

use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Symfony\Component\PropertyAccess\PropertyAccess;

class EntityActiveFilterFormatter
{
    private const LABEL_SEPARATOR = ', ';

    public function __invoke(FilterData $data, FilterInterface $filter)
    {
        /** @var string|callable|null $choiceLabel */
        $choiceLabel = $filter->getConfig()->getOption('choice_label');

        /** @var mixed $value */
        $value = $data->getValue();
        $isMultipleOperator = in_array($data->getOperator(), [Operator::In, Operator::NotIn], strict: true);
        $isEntityList = $isMultipleOperator && is_iterable($value);

        if (!$isEntityList) {
            return $this->formatEntity($value, $choiceLabel);
        }

        $labels = [];

        /** @var mixed $entity */
        foreach ($value as $entity) {
            $labels[] = (string) $this->formatEntity($entity, $choiceLabel);
        }

        return implode(self::LABEL_SEPARATOR, $labels);
    }

    /**
     * @param string|callable|null $choiceLabel
     */
    private function formatEntity(mixed $entity, mixed $choiceLabel): mixed
    {
        if (is_string($choiceLabel)) {
            /** @var object|array<array-key, mixed> $entity */
            return PropertyAccess::createPropertyAccessor()->getValue($entity, $choiceLabel);
        }

        if (is_callable($choiceLabel)) {
            return $choiceLabel($entity);
        }

        return (string) $entity;
    }
}
