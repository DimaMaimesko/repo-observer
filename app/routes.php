<?php

declare(strict_types=1);

use App\Application\Controller\Api\ConfirmController;
use App\Application\Controller\Api\JsonRpcController;
use App\Application\Controller\Api\MetricsController;
use App\Application\Controller\Api\SubscribeController;
use App\Application\Controller\Api\SubscriptionController;
use App\Application\Controller\Api\UnsubscribeController;
use App\Application\Controller\HomeController;
use App\Application\Controller\TestController;
use App\Application\Middleware\ApiKeyMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $app->options('/{routes:.*}', function (Request $request, Response $response) {
        // CORS Pre-Flight OPTIONS Request Handler
        return $response;
    });


//    $app->get('/', TestController::class);
    $app->get('/', HomeController::class);


    $app->group('/api', function (RouteCollectorProxy $group) {
        $group->post('/subscribe', SubscribeController::class);
        $group->get('/confirm/{token}', ConfirmController::class);
        $group->get('/unsubscribe/{token}', UnsubscribeController::class);
        $group->get('/subscriptions', SubscriptionController::class);
    })->add(ApiKeyMiddleware::class);


    // JSON-RPC endpoint
    $app->post('/rpc', JsonRpcController::class)->add(ApiKeyMiddleware::class);

    // Prometheus Metrics Endpoint
    $app->get('/metrics', MetricsController::class);


};
