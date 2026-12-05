<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionTransformer;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/integrations/doctrine-orm/expression-transformers
 */
interface ExpressionTransformerInterface
{
    public function transform(mixed $expression): mixed;
}
