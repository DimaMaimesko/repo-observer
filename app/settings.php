<?php

declare(strict_types=1);

use App\Application\Settings\Settings;
use App\Application\Settings\SettingsInterface;
use DI\ContainerBuilder;
use Monolog\Logger;

return function (ContainerBuilder $containerBuilder) {
    $containerBuilder->addDefinitions([
        SettingsInterface::class => function () {
            return new Settings([
                'displayErrorDetails' => true, // Should be set to false in production
                'logError'            => false,
                'logErrorDetails'     => false,
                'logger' => [
                    'name' => 'slim-app',
                    'path' => (getenv('DOCKER') ?: (getenv('docker') ?: ($_ENV['DOCKER'] ?? $_ENV['docker'] ?? false)))
                        ? 'php://stdout'
                        : __DIR__ . '/../logs/app.log',
                    'level' => Logger::DEBUG,
                ],
                'db' => [
                    'driver'   => 'pdo_pgsql',
                    'host'     => getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? 'localhost'),
                    'port'     => getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '5432'),
                    'dbname'   => getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'repo_observer'),
                    'user'     => getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'app'),
                    'password' => getenv('DB_PASSWORD') ?: ($_ENV['DB_PASSWORD'] ?? 'secret'),
                    'charset'  => 'utf8',
                ],
                'apiKey' => getenv('API_KEY') ?: ($_ENV['API_KEY'] ?? 'your-secret-api-key-change-in-production'),
            ]);
        }
    ]);
};