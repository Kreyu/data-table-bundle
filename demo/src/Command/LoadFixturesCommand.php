<?php

declare(strict_types=1);

namespace App\Command;

use App\Fixture\ProductFixture;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

#[AsCommand(
    name: 'app:load-fixtures',
    description: 'Recreate the database schema, load the demo products and reset every visitor to them',
)]
class LoadFixturesCommand
{
    public function __construct(
        private readonly ProductFixture $productFixture,
        private readonly Filesystem $filesystem,
        #[Autowire(param: 'app.seeded_database_path')]
        private readonly string $seededDatabasePath,
        #[Autowire(param: 'app.visitor_database_directory')]
        private readonly string $visitorDatabaseDirectory,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $this->filesystem->remove($this->seededDatabasePath);
        $productCount = $this->productFixture->load();
        $this->filesystem->remove($this->visitorDatabaseDirectory);

        $io->success(sprintf('Loaded %d products.', $productCount));

        return Command::SUCCESS;
    }
}
