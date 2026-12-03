<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ParameterFactory;

use Doctrine\ORM\Query\Parameter;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory\LikePattern;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;

class ParameterFactory implements ParameterFactoryInterface
{
    private const INVALID_PARAMETER_NAME_CHARACTERS = '/\W/';

    public function create(DoctrineOrmProxyQueryInterface $query, FilterData $data, FilterInterface $filter): array
    {
        $parameters = [];

        $filterName = preg_replace(
            pattern: self::INVALID_PARAMETER_NAME_CHARACTERS,
            replacement: '_',
            subject: $filter->getName(),
        );
        $name = $filterName.'_'.$query->getUniqueParameterId();

        /** @var mixed $value */
        $value = $data->getValue();
        $operator = $data->getOperator() ?? $filter->getConfig()->getDefaultOperator();

        if ($operator === Operator::Between) {
            /** @var mixed $from */
            $from = $value['from'] ?? null;

            /** @var mixed $to */
            $to = $value['to'] ?? null;

            if ($from !== null) {
                $parameters['from'] = new Parameter($name.'_from', $from);
            }

            if ($to !== null) {
                $parameters['to'] = new Parameter($name.'_to', $to);
            }

            return $parameters;
        }

        $parameters[] = new Parameter($name, match ($operator) {
            Operator::Contains, Operator::NotContains => '%'.$this->escapeLikeValue($value).'%',
            Operator::StartsWith => $this->escapeLikeValue($value).'%',
            Operator::EndsWith => '%'.$this->escapeLikeValue($value),
            default => $value,
        });

        return $parameters;
    }

    private function escapeLikeValue(mixed $value): string
    {
        return LikePattern::escape((string) $value);
    }
}
