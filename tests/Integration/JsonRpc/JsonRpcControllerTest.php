<?php

declare(strict_types=1);

namespace Tests\Integration\JsonRpc;

use Tests\Integration\TestCase;

class JsonRpcControllerTest extends TestCase
{
    private string $apiKey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->apiKey = $_ENV['API_KEY'] ?? 'your-secret-api-key-change-in-production';
    }

    public function testListMethodsReturnsAllRegisteredMethods(): void
    {
        $response = $this->rpcCall('system.listMethods', []);

        $this->assertArrayHasKey('methods', $response);
        $this->assertContains('subscription.subscribe', $response['methods']);
        $this->assertContains('subscription.confirm', $response['methods']);
        $this->assertContains('subscription.unsubscribe', $response['methods']);
        $this->assertContains('subscription.list', $response['methods']);
    }

    public function testSubscribeWithValidData(): void
    {
        $this->clearDatabase();

        $response = $this->rpcCall('subscription.subscribe', [
            'email' => 'integration-test@example.com',
            'repo' => 'php/php-src',
        ]);

        $this->assertTrue($response['success']);
    }

    public function testSubscribeValidationError(): void
    {
        $response = $this->rpcCallExpectingError('subscription.subscribe', [
            'email' => '', // Empty email
            'repo' => 'owner/repo',
        ]);

        $this->assertEquals(-32001, $response['code']);
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('errors', $response['data']);
    }

    public function testMethodNotFound(): void
    {
        $response = $this->rpcCallExpectingError('nonexistent.method', []);

        $this->assertEquals(-32601, $response['code']);
    }

    public function testBatchRequest(): void
    {
        $requests = [
            $this->buildRpcRequest('system.listMethods', [], 1),
            $this->buildRpcRequest('subscription.list', ['email' => 'test@example.com'], 2),
        ];

        $response = $this->sendRpcRequest($requests);
        $decoded = json_decode((string) $response->getBody(), true);

        $this->assertCount(2, $decoded);
    }

    public function testUnauthorizedWithoutApiKey(): void
    {
        // Create request WITHOUT API key
        $request = $this->createRequest('POST', '/rpc')
            ->withHeader('Content-Type', 'application/json')
            ->withoutHeader('X-Api-Key');

        $body = $request->getBody();
        $body->write(json_encode([
            'jsonrpc' => '2.0',
            'method' => 'system.listMethods',
            'params' => [],
            'id' => 1,
        ]));
        $body->rewind();

        $response = $this->getApp()->handle($request);

        $this->assertEquals(401, $response->getStatusCode());

        $decoded = json_decode((string) $response->getBody(), true);
        $this->assertEquals('Unauthorized', $decoded['error']);
    }

    /**
     * Helper: Make an RPC call and return the result.
     */
    private function rpcCall(string $method, array $params): array
    {
        $response = $this->sendRpcRequest($this->buildRpcRequest($method, $params, 1));
        $body = (string) $response->getBody();
        $decoded = json_decode($body, true);

        $this->assertArrayHasKey(
            'result',
            $decoded,
            'Expected result but got: ' . $body
        );

        return $decoded['result'];
    }

    /**
     * Helper: Make an RPC call expecting a JSON-RPC error.
     */
    private function rpcCallExpectingError(string $method, array $params): array
    {
        $response = $this->sendRpcRequest($this->buildRpcRequest($method, $params, 1));
        $body = (string) $response->getBody();
        $decoded = json_decode($body, true);

        $this->assertIsArray($decoded, 'Response should be valid JSON: ' . $body);
        $this->assertArrayHasKey('error', $decoded, 'Expected error but got: ' . $body);
        $this->assertIsArray($decoded['error'], 'Error should be JSON-RPC error object: ' . $body);

        return $decoded['error'];
    }

    /**
     * Helper: Build a JSON-RPC request array.
     */
    private function buildRpcRequest(string $method, array $params, int $id): array
    {
        return [
            'jsonrpc' => '2.0',
            'method' => $method,
            'params' => $params,
            'id' => $id,
        ];
    }

    /**
     * Helper: Send an RPC request with API key.
     */
    private function sendRpcRequest(array $payload)
    {
        $request = $this->createRequest('POST', '/rpc')
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('X-Api-Key', $this->apiKey);

        $body = $request->getBody();
        $body->write(json_encode($payload));
        $body->rewind();

        return $this->getApp()->handle($request);
    }
}