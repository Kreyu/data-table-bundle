<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionTransformer;

use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Expr\Comparison;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory\LikePattern;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/integrations/doctrine-orm/expression-transformers
 */
abstract class AbstractComparisonExpressionTransformer implements ExpressionTransformerInterface
{
    public function __construct(
        private readonly bool $transformLeftExpr = true,
        private readonly bool $transformRightExpr = true,
    ) {}

    public function transform(mixed $expression): Comparison
    {
        if (!$expression instanceof Comparison) {
            throw new UnexpectedTypeException($expression, Comparison::class);
        }

        return new Comparison(
            $this->getLeftExpression($expression),
            $expression->getOperator(),
            $this->getRightExpression($expression),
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

    private function getLeftExpression(Comparison $expression): mixed
    {
        if (!$this->transformLeftExpr) {
            return $expression->getLeftExpr();
        }

        return $this->transformLeftExpr($expression->getLeftExpr());
    }

    private function getRightExpression(Comparison $expression): mixed
    {
        if (!$this->transformRightExpr) {
            return $expression->getRightExpr();
        }

        /** @var mixed $rightExpression */
        $rightExpression = $expression->getRightExpr();

        if ($rightExpression instanceof LikePattern) {
            /** @var string|\Stringable $transformedPattern */
            $transformedPattern = $this->transformRightExpr($rightExpression->getPattern());

            return new LikePattern($transformedPattern);
        }

        return $this->transformRightExpr($rightExpression);
    }
}
