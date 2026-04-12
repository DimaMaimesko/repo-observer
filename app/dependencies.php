<?php

declare(strict_types=1);

use App\Application\Console\CheckNewReleasesCommand;
use App\Application\Controller\Api\MetricsController;
use App\Application\Middleware\ApiKeyMiddleware;
use App\Application\Middleware\MetricsMiddleware;
use App\Application\Settings\Settings;
use App\Application\Settings\SettingsInterface;
use App\Domain\Subscription\Entity\EmailType;
use App\Domain\Subscription\Entity\IdType;
use App\Domain\Subscription\Entity\RepoType;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\Service\ConfirmTokenGenerator;
use App\Domain\Subscription\Service\ConfirmTokenSender;
use App\Domain\Subscription\Service\GitHubRepositoryChecker;
use App\Domain\Subscription\Service\ReleaseNotificationSender;
use App\Domain\Subscription\UseCase\CheckNewReleases\Handler as CheckNewReleasesHandler;
use App\Domain\Subscription\UseCase\Confirm\Handler as ConfirmHandler;
use App\Domain\Subscription\UseCase\Subscribe\Handler as SubscribeHandler;
use App\Domain\Subscription\UseCase\Unsubscribe\Handler as UnsubscribeHandler;
use App\Infrastructure\GitHub\CachedGitHubRepositoryChecker;
use App\Infrastructure\GitHub\HttpGitHubRepositoryChecker;
use App\Infrastructure\Mailer\SymfonyReleaseNotificationSender;
use App\Infrastructure\Metrics\PrometheusMetrics;
use App\Infrastructure\Repository\DoctrineSubscriptionRepository;
use App\ReadModel\Subscription\SubscriptionFetcher;
use DI\ContainerBuilder;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Monolog\Processor\UidProcessor;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Application\JsonRpc\JsonRpcServer;
use App\Application\JsonRpc\Method\ConfirmMethod;
use App\Application\JsonRpc\Method\GetSubscriptionsMethod;
use App\Application\JsonRpc\Method\ListMethodsMethod;
use App\Application\JsonRpc\Method\SubscribeMethod;
use App\Application\JsonRpc\Method\UnsubscribeMethod;
use App\Application\JsonRpc\MethodRegistry;

return function (ContainerBuilder $containerBuilder) {
    $containerBuilder->addDefinitions([
        Connection::class => function (ContainerInterface $c): Connection {
            return $c->get(EntityManager::class)->getConnection();
        },
        LoggerInterface::class => function (ContainerInterface $c) {
            $settings = $c->get(SettingsInterface::class);

            $loggerSettings = $settings->get('logger');
            $logger = new Logger($loggerSettings['name']);

            $processor = new UidProcessor();
            $logger->pushProcessor($processor);

            $handler = new StreamHandler($loggerSettings['path'], $loggerSettings['level']);
            $logger->pushHandler($handler);

            return $logger;
        },
        EntityManager::class => function (ContainerInterface $c): EntityManager {
            $settings = $c->get(SettingsInterface::class);
            $dbSettings = $settings->get('db');

            $config = ORMSetup::createAttributeMetadataConfiguration(
                paths: [__DIR__ . '/../src/Domain'],
                isDevMode: true,
            );

            $config->setLazyGhostObjectEnabled(true);

            // Register custom types
            if (!Type::hasType(EmailType::NAME)) {
                Type::addType(EmailType::NAME, EmailType::class);
            }
            if (!Type::hasType(IdType::NAME)) {
                Type::addType(IdType::NAME, IdType::class);
            }
            if (!Type::hasType(RepoType::NAME)) {
                Type::addType(RepoType::NAME, RepoType::class);
            }

            $connection = DriverManager::getConnection($dbSettings, $config);

            return new EntityManager($connection, $config);
        },

        ValidatorInterface::class => function (ContainerInterface $c) {
            return Validation::createValidatorBuilder()
                ->enableAnnotationMapping()
                ->getValidator();
        },
        MailerInterface::class => function (ContainerInterface $container) {
            $config = require __DIR__ . '/../config/mailer.php';
            $transport = Transport::fromDsn($config['dsn']);
            return new Mailer($transport);
        },

        'mailer.from' => function () {
            $config = require __DIR__ . '/../config/mailer.php';
            return $config['from'];
        },

        'app.baseUrl' => function () {
            return $_ENV['APP_BASE_URL'] ?? 'http://localhost:8081';
        },


        ConfirmTokenSender::class => function (ContainerInterface $container) {
            return new ConfirmTokenSender(
                $container->get(MailerInterface::class),
                $container->get('mailer.from'),
                $container->get('app.baseUrl')
            );
        },

        SubscriptionRepository::class => \DI\autowire(DoctrineSubscriptionRepository::class),

        ConfirmTokenGenerator::class => \DI\autowire(ConfirmTokenGenerator::class),

        // HTTP client for GitHub API
        ClientInterface::class => function () {
            $token = $_ENV['GITHUB_TOKEN'] ?? null;

            $headers = [
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'RepoObserver/1.0',
                'X-GitHub-Api-Version' => '2022-11-28',
            ];

            if ($token !== null && $token !== '') {
                $headers['Authorization'] = sprintf('Bearer %s', $token);
            }

            return new GuzzleClient([
                'headers' => $headers,
            ]);
        },

        // Redis cache adapter
        RedisAdapter::class => function (ContainerInterface $container): RedisAdapter {
            $redisHost = $_ENV['REDIS_HOST'] ?? 'redis';
            $redisPort = (int) ($_ENV['REDIS_PORT'] ?? 6379);

            $redisConnection = RedisAdapter::createConnection(
                sprintf('redis://%s:%d', $redisHost, $redisPort)
            );

            return new RedisAdapter(
                $redisConnection,
                'github_api',
                0 // default TTL (we set it per-item in the decorator)
            );
        },

        // Base HTTP implementation
        HttpGitHubRepositoryChecker::class => function (ContainerInterface $container): HttpGitHubRepositoryChecker {
            return new HttpGitHubRepositoryChecker(
                $container->get(ClientInterface::class),
                $container->get(LoggerInterface::class),
            );
        },

        // Cached implementation (wraps the HTTP implementation)
        GitHubRepositoryChecker::class => function (ContainerInterface $container): GitHubRepositoryChecker {
            return new CachedGitHubRepositoryChecker(
                $container->get(HttpGitHubRepositoryChecker::class),
                $container->get(RedisAdapter::class),
                $container->get(LoggerInterface::class),
            );
        },

        ReleaseNotificationSender::class => function (ContainerInterface $container): ReleaseNotificationSender {
            return new SymfonyReleaseNotificationSender(
                $container->get(MailerInterface::class),
                $container->get('mailer.from'),
                $container->get('app.baseUrl'),
            );
        },

        // Use case handlers
        SubscribeHandler::class => \DI\autowire(SubscribeHandler::class),
        ConfirmHandler::class => \DI\autowire(ConfirmHandler::class),
        UnsubscribeHandler::class => \DI\autowire(UnsubscribeHandler::class),
        CheckNewReleasesHandler::class => \DI\autowire(CheckNewReleasesHandler::class),
        // Console commands
        CheckNewReleasesCommand::class => \DI\autowire(CheckNewReleasesCommand::class),

        SubscriptionFetcher::class => function (ContainerInterface $c): SubscriptionFetcher {
            return new SubscriptionFetcher(
                $c->get(Connection::class),
                $c->get(EntityManager::class)
            );
        },
        ApiKeyMiddleware::class => function (ContainerInterface $c): ApiKeyMiddleware {
            $settings = $c->get(SettingsInterface::class);
            return new ApiKeyMiddleware($settings->get('apiKey'));
        },
        PrometheusMetrics::class => DI\autowire(PrometheusMetrics::class),

        MetricsController::class => function (ContainerInterface $container) {
            return new MetricsController(
                $container->get(PrometheusMetrics::class)
            );
        },

        MetricsMiddleware::class => function (ContainerInterface $container) {
            return new MetricsMiddleware(
                $container->get(PrometheusMetrics::class)
            );
        },
        // JSON-RPC Method Registry
        MethodRegistry::class => function (ContainerInterface $c): MethodRegistry {
            $registry = new MethodRegistry($c);

            // Register all RPC methods
            $registry
                ->register('subscription.subscribe', SubscribeMethod::class)
                ->register('subscription.confirm', ConfirmMethod::class)
                ->register('subscription.unsubscribe', UnsubscribeMethod::class)
                ->register('subscription.list', GetSubscriptionsMethod::class)
                ->register('system.listMethods', ListMethodsMethod::class);

            return $registry;
        },

        // JSON-RPC Server
        JsonRpcServer::class => function (ContainerInterface $c): JsonRpcServer {
            return new JsonRpcServer(
                $c->get(MethodRegistry::class),
                $c->get(LoggerInterface::class)
            );
        },

        // JSON-RPC Method Handlers
        SubscribeMethod::class => \DI\autowire(SubscribeMethod::class),
        ConfirmMethod::class => \DI\autowire(ConfirmMethod::class),
        UnsubscribeMethod::class => \DI\autowire(UnsubscribeMethod::class),
        GetSubscriptionsMethod::class => \DI\autowire(GetSubscriptionsMethod::class),
        ListMethodsMethod::class => function (ContainerInterface $c): ListMethodsMethod {
            return new ListMethodsMethod($c->get(MethodRegistry::class));
        },
    ]);
};