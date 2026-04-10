<?php

declare(strict_types=1);

use App\Application\Settings\Settings;
use App\Application\Settings\SettingsInterface;
use App\Domain\Subscription\Entity\EmailType;
use App\Domain\Subscription\Entity\IdType;
use App\Domain\Subscription\Entity\RepoType;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\Service\ConfirmTokenGenerator;
use App\Domain\Subscription\Service\ConfirmTokenSender;
use App\Domain\Subscription\UseCase\Confirm\Handler as ConfirmHandler;
use App\Domain\Subscription\UseCase\Subscribe\Handler as SubscribeHandler;
use App\Domain\Subscription\UseCase\Unsubscribe\Handler as UnsubscribeHandler;
use App\Infrastructure\Repository\DoctrineSubscriptionRepository;
use App\ReadModel\Subscription\SubscriptionFetcher;
use DI\ContainerBuilder;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Monolog\Processor\UidProcessor;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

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

        ConfirmTokenSender::class => function (ContainerInterface $container) {
            return new ConfirmTokenSender(
                $container->get(MailerInterface::class),
                $container->get('mailer.from')
            );
        },

        SubscriptionRepository::class => \DI\autowire(DoctrineSubscriptionRepository::class),

        ConfirmTokenGenerator::class => \DI\autowire(ConfirmTokenGenerator::class),

        SubscribeHandler::class => \DI\autowire(SubscribeHandler::class),
        ConfirmHandler::class => \DI\autowire(ConfirmHandler::class),
        UnsubscribeHandler::class => \DI\autowire(UnsubscribeHandler::class),

        SubscriptionFetcher::class => function (ContainerInterface $c): SubscriptionFetcher {
            return new SubscriptionFetcher(
                $c->get(Connection::class),
                $c->get(EntityManager::class)
            );
        },
    ]);
};