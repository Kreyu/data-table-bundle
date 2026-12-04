<?php

declare(strict_types=1);

namespace App\DataTable;

use Kreyu\Bundle\DataTableBundle\Label\LabelContext;
use Kreyu\Bundle\DataTableBundle\Label\LabelStrategyInterface;

use function Symfony\Component\String\u;

/**
 * Turns a name into a translation key: the "createdOn" column becomes "product.field.created_on".
 */
class TranslationKeyLabelStrategy implements LabelStrategyInterface
{
    public function getLabel(string $name, LabelContext $context): string
    {
        $prefix = match ($context) {
            LabelContext::Column, LabelContext::Filter => 'product.field.',
            LabelContext::Action => 'product.action.',
        };

        return $prefix.u($name)->snake();
    }
}
