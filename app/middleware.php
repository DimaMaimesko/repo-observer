<?php

declare(strict_types=1);

use App\Application\Middleware\MetricsMiddleware;
use App\Application\Middleware\SessionMiddleware;
use Slim\App;

return function (App $app) {
    $app->add(MetricsMiddleware::class);
    $app->add(SessionMiddleware::class);

};
