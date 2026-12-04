<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
class Document
{
    public function __construct(
        #[ORM\Id, ORM\Column(type: 'uuid')]
        private readonly Uuid $id,
    ) {}

    public function getId(): Uuid
    {
        return $this->id;
    }
}
