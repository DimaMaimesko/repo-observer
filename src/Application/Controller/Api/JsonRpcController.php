<?php

declare(strict_types=1);

namespace App\Application\Controller\Api;

use App\Application\JsonRpc\JsonRpcServer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class JsonRpcController
{
    public function __construct(
        private readonly JsonRpcServer $server
    ) {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        // Get raw body
        $body = (string) $request->getBody();

        // Process the JSON-RPC request
        $result = $this->server->handle($body);

        // If result is null (notification), return 204 No Content
        if ($result === null) {
            return $response->withStatus(204);
        }

        // Write response
        $response->getBody()->write($result);

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }
}