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

    private const string VISITOR_ID_KEY = 'visitor_database_id';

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
        $this->requestStack->getSession()->set(self::VISITOR_ID_KEY, $visitorId);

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

    /**
     * @invariant Streamed responses connect after the session is closed, so the request keeps the id too.
     */
    private function findVisitorDatabasePath(): ?string
    {
        $request = $this->requestStack->getMainRequest();
        $hasSessionCookie = $request?->hasPreviousSession() ?? false;

        if (!$hasSessionCookie) {
            return null;
        }

        $visitorId = $request->attributes->get(self::VISITOR_ID_KEY)
            ?? $request->getSession()->get(self::VISITOR_ID_KEY);

        if ($visitorId === null) {
            return null;
        }

        $request->attributes->set(self::VISITOR_ID_KEY, $visitorId);

        return $this->createVisitorDatabasePath($visitorId);
    }

    private function createVisitorDatabasePath(string $visitorId): string
    {
        return Path::join($this->visitorDatabaseDirectory, $visitorId.'.db');
    }

    /**
     * @invariant A parallel request can remove a file after it's listed, so reading its time may fail.
     */
    private function removeIdleDatabases(): void
    {
        $idleSince = time() - (self::IDLE_LIFETIME_MINUTES * 60);
        $idleDatabases = new Finder()
            ->files()
            ->in($this->visitorDatabaseDirectory)
            ->filter(static function (\SplFileInfo $file) use ($idleSince): bool {
                $modifiedAt = @filemtime($file->getPathname());

                return $modifiedAt !== false && $modifiedAt < $idleSince;
            });

        $this->filesystem->remove($idleDatabases);
    }
}
