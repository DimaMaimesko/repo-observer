<?php

declare(strict_types=1);

namespace Tests\Integration;

use DI\Container;
use DI\ContainerBuilder;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\EntityManager;
use Exception;
use PHPUnit\Framework\TestCase as PHPUnit_TestCase;

class TestCase extends PHPUnit_TestCase
{
    private ?Container $container = null;

    /**
     * @return Container
     * @throws Exception
     */
    protected function getContainer(): Container
    {
        if ($this->container === null) {
            // Instantiate PHP-DI ContainerBuilder
            $containerBuilder = new ContainerBuilder();

            // Set up settings - use absolute path from project root
            $settings = require __DIR__ . '/../../app/settings.php';
            $settings($containerBuilder);

            // Set up dependencies
            $dependencies = require __DIR__ . '/../../app/dependencies.php';
            $dependencies($containerBuilder);

            // Set up repositories
            $repositories = require __DIR__ . '/../../app/repositories.php';
            $repositories($containerBuilder);

            // Build PHP-DI Container instance
            $this->container = $containerBuilder->build();
        }

        return $this->container;
    }

    /**
     * Clear database tables before each test
     */
    protected function clearDatabase(): void
    {
        try {
            $entityManager = $this->getContainer()->get(EntityManager::class);
            $connection = $entityManager->getConnection();
            $platform = $connection->getDatabasePlatform();

            // Get all table names
            $schemaManager = $connection->createSchemaManager();
            $tables = $schemaManager->listTableNames();

            if ($platform instanceof PostgreSQLPlatform) {
                // For PostgreSQL
                foreach ($tables as $table) {
                    $connection->executeStatement("TRUNCATE TABLE \"$table\" CASCADE");
                }
            } else {
                // For MySQL
                $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
                foreach ($tables as $table) {
                    $connection->executeStatement("TRUNCATE TABLE `$table`");
                }
                $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
            }
        } catch (Exception $e) {
            // Ignore errors if tables don't exist yet
        }
    }
}