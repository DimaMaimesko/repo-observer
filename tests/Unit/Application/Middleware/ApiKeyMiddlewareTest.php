<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Middleware;

use App\Application\Middleware\ApiKeyMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\StreamFactory;
use Slim\Psr7\Headers;
use Slim\Psr7\Request as SlimRequest;
use Slim\Psr7\Uri;

class ApiKeyMiddlewareTest extends TestCase
{
    private const API_KEY = 'test-secret-key';

    private function createMiddleware(): ApiKeyMiddleware
    {
        return new ApiKeyMiddleware(self::API_KEY);
    }

    private function createRequest(array $headers = []): ServerRequestInterface
    {
        $uri = new Uri('', '', 80, '/api/test');
        $handle = fopen('php://temp', 'w+');
        $stream = (new StreamFactory())->createStreamFromResource($handle);

        $h = new Headers();
        foreach ($headers as $name => $value) {
            $h->addHeader($name, $value);
        }

        return new SlimRequest('GET', $uri, $h, [], [], $stream);
    }

    private function createHandler(): RequestHandlerInterface
    {
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')
            ->willReturn((new ResponseFactory())->createResponse(200));

        return $handler;
    }

    public function testReturns401WhenApiKeyIsMissing(): void
    {
        $middleware = $this->createMiddleware();
        $request = $this->createRequest();
        $handler = $this->createHandler();

        $response = $middleware->process($request, $handler);

        $this->assertSame(401, $response->getStatusCode());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertSame('Unauthorized', $body['error']);
    }

    public function testReturns401WhenApiKeyIsInvalid(): void
    {
        $middleware = $this->createMiddleware();
        $request = $this->createRequest(['X-Api-Key' => 'wrong-key']);
        $handler = $this->createHandler();

        $response = $middleware->process($request, $handler);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testPassesRequestWhenApiKeyIsValid(): void
    {
        $middleware = $this->createMiddleware();
        $request = $this->createRequest(['X-Api-Key' => self::API_KEY]);
        $handler = $this->createHandler();

        $response = $middleware->process($request, $handler);

        $this->assertSame(200, $response->getStatusCode());
    }
}