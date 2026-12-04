<?php

declare(strict_types=1);

namespace App\Command;

use App\Fixture\ProductFixture;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:load-fixtures', description: 'Recreate the database schema and load the demo products')]
class LoadFixturesCommand
{
    public function __construct(
        private readonly ProductFixture $productFixture,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $productCount = $this->productFixture->load();

        $io->success(sprintf('Loaded %d products.', $productCount));

        return Command::SUCCESS;
    }
}
