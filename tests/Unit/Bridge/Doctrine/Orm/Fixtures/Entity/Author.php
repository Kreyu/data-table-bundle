<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UlidType;
use Symfony\Component\Uid\Ulid;

#[ORM\Entity]
class Author
{
    public function __construct(
        #[ORM\Id, ORM\Column(type: UlidType::NAME)]
        private readonly Ulid $id,
    ) {}

    public function getId(): Ulid
    {
        return $this->id;
    }
}
