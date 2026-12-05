<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Label;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/extensibility
 */
interface LabelStrategyInterface
{
    public function getLabel(string $name, LabelContext $context): string;
}
