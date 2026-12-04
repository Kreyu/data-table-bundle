<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Label;

interface LabelStrategyInterface
{
    public function getLabel(string $name, LabelContext $context): string;
}
