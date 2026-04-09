<?php

declare(strict_types=1);

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;

return [
    'dsn' => $_ENV['MAILER_DSN'] ?? 'smtp://localhost:1025',
    'from' => $_ENV['MAILER_FROM'] ?? 'noreply@example.com',
];