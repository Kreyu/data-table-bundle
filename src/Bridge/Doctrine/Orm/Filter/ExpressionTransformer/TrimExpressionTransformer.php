<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionTransformer;

use Doctrine\ORM\Query\Expr;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/integrations/doctrine-orm/expression-transformers
 */
class TrimExpressionTransformer extends AbstractComparisonExpressionTransformer
{
    protected function transformLeftExpr(mixed $leftExpr): Expr\Func
    {
        return new Expr\Func('TRIM', [$leftExpr]);
    }

    protected function transformRightExpr(mixed $rightExpr): Expr\Func
    {
        return new Expr\Func('TRIM', [$rightExpr]);
    }
}
