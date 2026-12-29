<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionTransformer;

use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Expr\Comparison;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory\LikePattern;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory\ValueList;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/integrations/doctrine-orm/expression-transformers
 */
abstract class AbstractComparisonExpressionTransformer implements ExpressionTransformerInterface
{
    public function __construct(
        private readonly bool $transformLeftExpr = true,
        private readonly bool $transformRightExpr = true,
    ) {}

    public function transform(mixed $expression): mixed
    {
        if (!$expression instanceof Comparison) {
            return $expression;
        }

        return new Comparison(
            $this->getLeftExpression($expression->getLeftExpr()),
            $expression->getOperator(),
            $this->getRightExpression($expression->getRightExpr()),
        );
    }

    protected function transformLeftExpr(mixed $leftExpr): mixed
    {
        return $leftExpr;
    }

    protected function transformRightExpr(mixed $rightExpr): mixed
    {
        return $rightExpr;
    }

    protected function getExpressionBuilder(): Expr
    {
        return new Expr();
    }

    private function getLeftExpression(mixed $leftExpression): mixed
    {
        if (!$this->transformLeftExpr) {
            return $leftExpression;
        }

        return $this->transformLeftExpr($leftExpression);
    }

    private function getRightExpression(mixed $rightExpression): mixed
    {
        if (!$this->transformRightExpr) {
            return $rightExpression;
        }

        if ($rightExpression instanceof LikePattern) {
            /** @var string|\Stringable $transformedPattern */
            $transformedPattern = $this->transformRightExpr($rightExpression->getPattern());

            return new LikePattern($transformedPattern);
        }

        if ($rightExpression instanceof ValueList) {
            /** @var list<string|\Stringable> $transformedValues */
            $transformedValues = array_map($this->transformRightExpr(...), $rightExpression->getValues());

            return new ValueList($transformedValues);
        }

        return $this->transformRightExpr($rightExpression);
    }
}
