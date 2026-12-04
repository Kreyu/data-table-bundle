<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Article
{
    public function __construct(
        #[ORM\Id, ORM\Column]
        private readonly int $id,
        #[ORM\Column]
        private readonly \DateTimeImmutable $createdAt,
        #[ORM\Column(nullable: true)]
        private readonly ?\DateTimeImmutable $publishedAt = null,
    ) {}

    public function getId(): int
    {
        return $this->id;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }
}
