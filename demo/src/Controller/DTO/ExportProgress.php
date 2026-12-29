<?php

declare(strict_types=1);

namespace App\Controller\DTO;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class ExportProgress
{
    public function __construct(
        public readonly string $label,
        public readonly ?int $exported = null,
        public readonly ?int $total = null,
        public readonly ?string $downloadUrl = null,
    ) {}
}
