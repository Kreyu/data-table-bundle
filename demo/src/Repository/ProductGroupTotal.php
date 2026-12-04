<?php

declare(strict_types=1);

namespace App\Repository;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Product count and price sum of one group, over every page of the table.
 */
#[Exclude]
class ProductGroupTotal
{
    public function __construct(
        public readonly int $productCount,
        public readonly int $priceCents,
    ) {}
}
