<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Label;

enum LabelContext: string
{
    case Column = 'column';
    case Filter = 'filter';
    case Action = 'action';
}
