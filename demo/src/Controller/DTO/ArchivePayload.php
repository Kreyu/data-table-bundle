<?php

declare(strict_types=1);

namespace App\Controller\DTO;

use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

#[Exclude]
class ArchivePayload
{
    /**
     * @param list<int> $id
     */
    public function __construct(
        #[\SensitiveParameter]
        #[SerializedName('_token')]
        #[Assert\NotBlank]
        public readonly string $token = '',
        #[Assert\All([new Assert\Positive()])]
        public readonly array $id = [],
    ) {}
}
