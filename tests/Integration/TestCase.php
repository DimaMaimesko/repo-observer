<?php

declare(strict_types=1);

namespace Tests\Integration;

use DI\Container;
use DI\ContainerBuilder;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\EntityManager;
use Exception;
use GuzzleHttp\Client as GuzzleClient;
use PHPUnit\Framework\TestCase as PHPUnit_TestCase;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\StreamFactory;
use Slim\Psr7\Headers;
use Slim\Psr7\Request as SlimRequest;
use Slim\Psr7\Uri;

class TestCase extends PHPUnit_TestCase
{
    private ?Container $container = null;
    private ?App $app = null;

    /**
     * @return Container
     * @throws Exception
     */
    protected function getContainer(): Container
    {
        if ($this->container === null) {
            $this->buildApp();
        }

        return $this->container;
    }

    /**
     * @return App
     * @throws Exception
     */
    protected function getApp(): App
    {
        if ($this->app === null) {
            $this->buildApp();
        }

        return $this->app;
    }

    private function buildApp(): void
    {
        $containerBuilder = new ContainerBuilder();

        $settings = require __DIR__ . '/../../app/settings.php';
        $settings($containerBuilder);

        $dependencies = require __DIR__ . '/../../app/dependencies.php';
        $dependencies($containerBuilder);

        $repositories = require __DIR__ . '/../../app/repositories.php';
        $repositories($containerBuilder);

        $this->container = $containerBuilder->build();

        AppFactory::setContainer($this->container);
        $this->app = AppFactory::create();

        $middleware = require __DIR__ . '/../../app/middleware.php';
        $middleware($this->app);

        $routes = require __DIR__ . '/../../app/routes.php';
        $routes($this->app);

        // Error middleware must be added LAST (runs first in the stack)
        $this->app->addErrorMiddleware(true, false, true);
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

            $schemaManager = $connection->createSchemaManager();
            $tables = $schemaManager->listTableNames();

            if ($platform instanceof PostgreSQLPlatform) {
                foreach ($tables as $table) {
                    $connection->executeStatement("TRUNCATE TABLE \"$table\" CASCADE");
                }
            } else {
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

    protected function createRequest(
        string $method,
        string $path,
        array $headers = ['HTTP_ACCEPT' => 'application/json'],
        array $cookies = [],
        array $serverParams = []
    ): Request {
        if (str_starts_with($path, '/api') && !isset($headers['X-Api-Key'])) {
            $headers['X-Api-Key'] = $_ENV['API_KEY'] ?? 'your-secret-api-key-change-in-production';
        }

        $queryString = '';
        if (str_contains($path, '?')) {
            [$path, $queryString] = explode('?', $path, 2);
        }

        $uri = new Uri('', '', 80, $path, $queryString);
        $handle = fopen('php://temp', 'w+');
        $stream = (new StreamFactory())->createStreamFromResource($handle);

        $h = new Headers();
        foreach ($headers as $name => $value) {
            $h->addHeader($name, $value);
        }

        return new SlimRequest($method, $uri, $h, $cookies, $serverParams, $stream);
    }

    /**
     * Clear all messages from Mailpit
     */
    protected function clearMailpit(): void
    {
        $mailpitUrl = $this->getMailpitApiUrl();

        try {
            (new GuzzleClient())->delete($mailpitUrl . '/api/v1/messages');
        } catch (\Throwable) {
            // Mailpit may not be running
        }
    }

    /**
     * Fetch all messages from Mailpit
     *
     * @return array
     */
    protected function getMailpitMessages(): array
    {
        $mailpitUrl = $this->getMailpitApiUrl();

        $response = (new GuzzleClient())->get($mailpitUrl . '/api/v1/messages');
        $data = json_decode((string) $response->getBody(), true);

        return $data['messages'] ?? [];
    }

    /**
     * Fetch a single message's full details from Mailpit
     */
    protected function getMailpitMessage(string $messageId): array
    {
        $mailpitUrl = $this->getMailpitApiUrl();

        $response = (new GuzzleClient())->get($mailpitUrl . '/api/v1/message/' . $messageId);

        return json_decode((string) $response->getBody(), true);
    }

    private function getMailpitApiUrl(): string
    {
        return $_ENV['MAILPIT_API_URL'] ?? 'http://mailer:8025';
    }
}