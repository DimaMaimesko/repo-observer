<?php

declare(strict_types=1);

namespace App\Application\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

class ApiKeyMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly string $apiKey,
    ) {
    }

    public function process(Request $request, RequestHandler $handler): Response
    {
        $providedKey = $request->getHeaderLine('X-Api-Key');

        if ($providedKey === '' || !hash_equals($this->apiKey, $providedKey)) {
            $response = new SlimResponse();
            $response->getBody()->write(json_encode([
                'error' => 'Unauthorized',
                'message' => 'Invalid or missing API key.',
            ]));

            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(401);
        }

        return $handler->handle($request);
    }
}