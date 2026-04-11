<?php

declare(strict_types=1);

use App\Application\Controller\Api\ConfirmController;
use App\Application\Controller\Api\SubscribeController;
use App\Application\Controller\Api\SubscriptionController;
use App\Application\Controller\Api\UnsubscribeController;
use App\Application\Controller\HomeController;
use App\Application\Controller\TestController;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;

return function (App $app) {
    $app->options('/{routes:.*}', function (Request $request, Response $response) {
        // CORS Pre-Flight OPTIONS Request Handler
        return $response;
    });


//    $app->get('/', TestController::class);
    $app->get('/', HomeController::class);


    $app->post('/api/subscribe', SubscribeController::class);
    $app->get('/api/confirm/{token}', ConfirmController::class);
    $app->get('/api/unsubscribe/{token}', UnsubscribeController::class);
    $app->get('/api/subscriptions', SubscriptionController::class);


};
