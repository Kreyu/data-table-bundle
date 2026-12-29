<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory;

use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Expr\Comparison;
use Doctrine\ORM\Query\Parameter;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ParameterFactory\ListParameter;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;

class ExpressionFactory implements ExpressionFactoryInterface
{
    public function create(
        DoctrineOrmProxyQueryInterface $query,
        FilterData $data,
        FilterInterface $filter,
        array $parameters,
    ): mixed {
        if ($parameters === []) {
            throw new InvalidArgumentException('The expression factory requires at least one parameter.');
        }

        $queryPath = $query->getAliasResolver()->resolve($filter->getQueryPath(), $query->getQueryBuilder());

        $operator = $data->getOperator() ?? $filter->getConfig()->getDefaultOperator();

        $expr = new Expr();

        if (Operator::Between === $operator) {
            $parameterFrom = $parameters['from'] ?? null;
            $parameterTo = $parameters['to'] ?? null;

            if ($parameterFrom && $parameterTo) {
                return $expr->between($queryPath, ':'.$parameterFrom->getName(), ':'.$parameterTo->getName());
            }

            throw new InvalidArgumentException('Operator "between" requires "from" and "to" parameters.');
        }

        $listParameters = array_filter(
            $parameters,
            static fn (Parameter $parameter): bool => $parameter instanceof ListParameter,
        );

        if ($listParameters !== []) {
            $isNegated = in_array($operator, [Operator::NotEquals, Operator::NotIn], strict: true);

            return new Comparison(
                $queryPath,
                $isNegated ? 'NOT IN' : 'IN',
                new ValueList(array_map(
                    static fn (Parameter $parameter): string => ':'.$parameter->getName(),
                    array_values($listParameters),
                )),
            );
        }

        $parameter = $parameters[array_key_first($parameters)];
        $isList = ListParameter::isList($parameter);

        if ($isList) {
            $operator = match ($operator) {
                Operator::Equals => Operator::In,
                Operator::NotEquals => Operator::NotIn,
                default => $operator,
            };
        }

        $exprMethod = match ($operator) {
            Operator::Equals => $expr->eq(...),
            Operator::NotEquals => $expr->neq(...),
            Operator::GreaterThan => $expr->gt(...),
            Operator::GreaterThanEquals => $expr->gte(...),
            Operator::LessThan => $expr->lt(...),
            Operator::LessThanEquals => $expr->lte(...),
            Operator::Contains, Operator::StartsWith, Operator::EndsWith => static fn (
                string $x,
                string $y,
            ): Comparison => $expr->like($x, new LikePattern($y)),
            Operator::NotContains => static fn (
                string $x,
                string $y,
            ): Comparison => $expr->notLike($x, new LikePattern($y)),
            Operator::In => $expr->in(...),
            Operator::NotIn => $expr->notIn(...),
        };

        return $exprMethod($queryPath, ':'.$parameter->getName());
    }
}
