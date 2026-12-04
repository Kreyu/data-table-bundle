<?php

declare(strict_types=1);

namespace App\Enum;

enum ProductStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Backordered = 'backordered';
    case Discontinued = 'discontinued';
    case Archived = 'archived';
}
