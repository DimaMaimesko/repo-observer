<?php

declare(strict_types=1);

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Service\ConfirmTokenSender;
use DI\ContainerBuilder;

require __DIR__ . '/../vendor/autoload.php';

// Bootstrap the container
$containerBuilder = new ContainerBuilder();

// Load settings
$settings = require __DIR__ . '/../app/settings.php';
$settings($containerBuilder);

// Load dependencies
$dependencies = require __DIR__ . '/../app/dependencies.php';
$dependencies($containerBuilder);

$container = $containerBuilder->build();

// Get the mailer service
/** @var ConfirmTokenSender $sender */
$sender = $container->get(ConfirmTokenSender::class);

// Send test email
try {
    $testEmail = new Email('test@example.com');
    $testToken = 'TEST-TOKEN-' . bin2hex(random_bytes(8));

    echo "Sending test email to {$testEmail->getValue()}...\n";
    echo "Token: {$testToken}\n";

    $sender->send($testEmail, $testToken);

    echo "✅ Email sent successfully!\n";
    echo "📧 Check Mailpit at: http://localhost:8025\n";
} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}