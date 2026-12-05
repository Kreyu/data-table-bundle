<?php

declare(strict_types=1);

namespace App\Repository;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class ProductGroupTotal
{
    public function __construct(
        public readonly int $productCount,
        public readonly int $priceCents,
    ) {}
}
