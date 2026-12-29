<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Formatter;

use Doctrine\Common\Collections\Collection;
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
        $choiceLabel = $filter->getConfig()->getOption('choice_label') ?? $this->getFormChoiceLabel($filter);

        /** @var mixed $value */
        $value = $data->getValue();
        $isMultipleOperator = in_array($data->getOperator(), [Operator::In, Operator::NotIn], strict: true);
        $isArrayOfEntities = is_array($value) && ($isMultipleOperator || array_is_list($value));
        $isEntityList = $isArrayOfEntities || $value instanceof Collection;

        if (!$isEntityList) {
            return $this->formatEntity($value, $choiceLabel);
        }

        /** @var iterable<array-key, mixed> $entities */
        $entities = $value;
        $labels = [];

        /** @var mixed $entity */
        foreach ($entities as $entity) {
            $labels[] = (string) $this->formatEntity($entity, $choiceLabel);
        }

        return implode(self::LABEL_SEPARATOR, $labels);
    }

    /**
     * @invariant The form also passes the choice key and value, which an active filter doesn't have.
     */
    private function getFormChoiceLabel(FilterInterface $filter): string|callable|null
    {
        /** @var mixed $choiceLabel */
        $choiceLabel = $filter->getConfig()->getOption('form_options')['choice_label'] ?? null;

        if (is_string($choiceLabel)) {
            return $choiceLabel;
        }

        if (!is_callable($choiceLabel)) {
            return null;
        }

        $requiredParameterCount = (new \ReflectionFunction($choiceLabel(...)))->getNumberOfRequiredParameters();

        return $requiredParameterCount <= 1 ? $choiceLabel : null;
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
