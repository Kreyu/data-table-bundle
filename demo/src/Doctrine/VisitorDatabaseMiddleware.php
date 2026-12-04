<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;

#[AsMiddleware]
class VisitorDatabaseMiddleware implements Middleware
{
    public function __construct(
        private readonly VisitorDatabase $visitorDatabase,
    ) {}

    public function wrap(Driver $driver): Driver
    {
        return new VisitorDatabaseDriver($driver, $this->visitorDatabase);
    }
}
