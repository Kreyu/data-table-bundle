<?php

declare(strict_types=1);

namespace App\Controller\DTO;

use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Body of the delete form action: the CSRF token.
 */
#[Exclude]
class DeletePayload
{
    public function __construct(
        #[\SensitiveParameter]
        #[SerializedName('_token')]
        #[Assert\NotBlank]
        public readonly string $token = '',
    ) {}
}
