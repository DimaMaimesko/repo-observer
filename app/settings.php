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
                    'path' => isset($_ENV['docker']) ? 'php://stdout' : __DIR__ . '/../logs/app.log',
                    'level' => Logger::DEBUG,
                ],
                'db' => [
                    'driver'   => 'pdo_pgsql',
                    'host'     => $_ENV['DB_HOST']     ?? 'localhost',
                    'port'     => $_ENV['DB_PORT']     ?? '5432',
                    'dbname'   => $_ENV['DB_NAME']     ?? 'repo_observer',
                    'user'     => $_ENV['DB_USER']     ?? 'app',
                    'password' => $_ENV['DB_PASSWORD'] ?? 'secret',
                    'charset'  => 'utf8',
                ],
            ]);
        }
    ]);
};