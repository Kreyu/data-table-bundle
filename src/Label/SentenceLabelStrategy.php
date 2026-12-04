<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Label;

use Kreyu\Bundle\DataTableBundle\Util\StringUtil;

final class SentenceLabelStrategy implements LabelStrategyInterface
{
    public function getLabel(string $name, LabelContext $context): string
    {
        return StringUtil::camelToSentence($name);
    }
}
