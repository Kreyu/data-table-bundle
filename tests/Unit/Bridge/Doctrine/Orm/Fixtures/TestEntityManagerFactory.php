<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures;

use Doctrine\Common\EventManager;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\TypeRegistry;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Doctrine\Types\UlidType;

class TestEntityManagerFactory
{
    /**
     * @param list<Middleware> $middlewares
     */
    public static function create(array $middlewares = []): EntityManagerInterface
    {
        if (!\extension_loaded('pdo_sqlite')) {
            TestCase::markTestSkipped('Extension pdo_sqlite is required.');
        }

        $config = ORMSetup::createAttributeMetadataConfiguration([], true);
        $config->setMiddlewares($middlewares);

        if (PHP_VERSION_ID >= 80_400 && method_exists($config, 'enableNativeLazyObjects')) {
            $config->enableNativeLazyObjects(true);
        }

        self::registerUlidType($config);

        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ], $config);

        return new EntityManager(
            $connection,
            $config,
            new EventManager(),
        );
    }

    private static function registerUlidType(Configuration $config): void
    {
        $hasTypeProvider = method_exists($config, 'setTypeProvider');

        if ($hasTypeProvider) {
            $config->setTypeProvider(new TypeRegistry([UlidType::NAME => UlidType::class]));

            return;
        }

        // @mago-expect analysis:deprecated-method
        $isUlidRegistered = Type::hasType(UlidType::NAME);

        if (!$isUlidRegistered) {
            // @mago-expect analysis:deprecated-method
            Type::addType(UlidType::NAME, UlidType::class);
        }
    }
}
