<?php

declare(strict_types=1);

use App\Application\Settings\Settings;
use App\Application\Settings\SettingsInterface;
use App\Domain\Subscription\Entity\EmailType;
use App\Domain\Subscription\Entity\IdType;
use App\Domain\Subscription\Entity\RepositoryType;
use App\Domain\Subscription\Service\ConfirmTokenSender;
use DI\ContainerBuilder;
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
            if (!Type::hasType(RepositoryType::NAME)) {
                Type::addType(RepositoryType::NAME, RepositoryType::class);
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
    ]);
};