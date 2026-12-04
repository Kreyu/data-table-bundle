<?php

declare(strict_types=1);

namespace App\Doctrine;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\RequestStack;

class VisitorDatabase
{
    public const int IDLE_LIFETIME_MINUTES = 30;

    private const string VISITOR_ID_SESSION_KEY = 'visitor_database_id';

    private const int VISITOR_ID_BYTES = 16;

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Filesystem $filesystem,
        #[Autowire(param: 'app.seeded_database_path')]
        private readonly string $seededDatabasePath,
        #[Autowire(param: 'app.visitor_database_directory')]
        private readonly string $visitorDatabaseDirectory,
    ) {}

    public function isPrepared(): bool
    {
        $visitorDatabasePath = $this->findVisitorDatabasePath();

        if ($visitorDatabasePath === null) {
            return false;
        }

        return $this->filesystem->exists($visitorDatabasePath);
    }

    public function prepare(): void
    {
        $visitorId = bin2hex(random_bytes(self::VISITOR_ID_BYTES));
        $visitorDatabasePath = $this->createVisitorDatabasePath($visitorId);

        $this->filesystem->copy($this->seededDatabasePath, $visitorDatabasePath);
        $this->filesystem->touch($visitorDatabasePath);
        $this->requestStack->getSession()->set(self::VISITOR_ID_SESSION_KEY, $visitorId);

        $this->removeIdleDatabases();
    }

    /**
     * @invariant Console commands have no request, so they read and write the seeded file itself.
     */
    public function provideConnectionPath(): string
    {
        $request = $this->requestStack->getMainRequest();

        if ($request === null) {
            return $this->seededDatabasePath;
        }

        $visitorDatabasePath = $this->findVisitorDatabasePath();

        if ($visitorDatabasePath === null) {
            throw new \LogicException(sprintf('No visitor database is prepared for "%s".', $request->getRequestUri()));
        }

        $this->filesystem->touch($visitorDatabasePath);

        return $visitorDatabasePath;
    }

    private function findVisitorDatabasePath(): ?string
    {
        $request = $this->requestStack->getMainRequest();
        $hasSessionCookie = $request?->hasPreviousSession() ?? false;

        if (!$hasSessionCookie) {
            return null;
        }

        $visitorId = $request->getSession()->get(self::VISITOR_ID_SESSION_KEY);

        if ($visitorId === null) {
            return null;
        }

        return $this->createVisitorDatabasePath($visitorId);
    }

    private function createVisitorDatabasePath(string $visitorId): string
    {
        return Path::join($this->visitorDatabaseDirectory, $visitorId.'.db');
    }

    private function removeIdleDatabases(): void
    {
        $idleSince = time() - (self::IDLE_LIFETIME_MINUTES * 60);
        $idleDatabases = new Finder()
            ->files()
            ->in($this->visitorDatabaseDirectory)
            ->filter(static fn (\SplFileInfo $file): bool => $file->getMTime() < $idleSince);

        $this->filesystem->remove($idleDatabases);
    }
}
