<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

enum AsyncLoading: string
{
    case Lazy = 'lazy';
    case Eager = 'eager';
}
