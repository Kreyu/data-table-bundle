<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Persistence;

class ChainPersistenceClearer implements PersistenceClearerInterface
{
    /**
     * @param iterable<PersistenceClearerInterface> $clearers
     */
    public function __construct(
        private readonly iterable $clearers,
    ) {}

    public function clear(PersistenceSubjectInterface $subject): void
    {
        foreach ($this->clearers as $clearer) {
            $clearer->clear($subject);
        }
    }
}
