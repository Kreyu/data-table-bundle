<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Persistence;

class PersistenceSubjectAggregate implements PersistenceSubjectInterface
{
    public function __construct(
        private string $identifier,
        private mixed $subject,
    ) {}

    public function getDataTablePersistenceIdentifier(): string
    {
        return $this->identifier;
    }

    public function getSubject(): mixed
    {
        return $this->subject;
    }
}
