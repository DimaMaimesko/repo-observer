<?php

declare(strict_types=1);

namespace App\Application\JsonRpc;

use Psr\Log\LoggerInterface;

/**
 * JSON-RPC 2.0 Server implementation.
 *
 * Supports:
 * - Single requests
 * - Batch requests
 * - Notifications (requests without id)
 */
class JsonRpcServer
{
    private const JSON_RPC_VERSION = '2.0';

    // Standard JSON-RPC error codes
    private const PARSE_ERROR = -32700;
    private const INVALID_REQUEST = -32600;
    private const METHOD_NOT_FOUND = -32601;
    private const INVALID_PARAMS = -32602;
    private const INTERNAL_ERROR = -32603;

    public function __construct(
        private readonly MethodRegistry $registry,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Process a JSON-RPC request body and return the response.
     *
     * @param string $requestBody Raw JSON request body
     * @return string|null JSON response (null for notifications)
     */
    public function handle(string $requestBody): ?string
    {
        // Parse JSON
        $decoded = json_decode($requestBody, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $this->encodeResponse($this->createErrorResponse(
                null,
                self::PARSE_ERROR,
                'Parse error: Invalid JSON'
            ));
        }

        // Check if it's a batch request
        if ($this->isBatchRequest($decoded)) {
            return $this->handleBatch($decoded);
        }

        return $this->handleSingle($decoded);
    }

    /**
     * Handle a single JSON-RPC request.
     */
    private function handleSingle(mixed $request): ?string
    {
        // Validate request structure
        if (!is_array($request)) {
            return $this->encodeResponse($this->createErrorResponse(
                null,
                self::INVALID_REQUEST,
                'Invalid Request: Expected object'
            ));
        }

        $id = $request['id'] ?? null;
        $isNotification = !array_key_exists('id', $request);

        // Validate JSON-RPC version
        if (($request['jsonrpc'] ?? null) !== self::JSON_RPC_VERSION) {
            if ($isNotification) {
                return null;
            }
            return $this->encodeResponse($this->createErrorResponse(
                $id,
                self::INVALID_REQUEST,
                'Invalid Request: jsonrpc must be "2.0"'
            ));
        }

        // Validate method
        $method = $request['method'] ?? null;
        if (!is_string($method) || $method === '') {
            if ($isNotification) {
                return null;
            }
            return $this->encodeResponse($this->createErrorResponse(
                $id,
                self::INVALID_REQUEST,
                'Invalid Request: method must be a non-empty string'
            ));
        }

        // Check if method exists
        if (!$this->registry->has($method)) {
            if ($isNotification) {
                return null;
            }
            return $this->encodeResponse($this->createErrorResponse(
                $id,
                self::METHOD_NOT_FOUND,
                "Method not found: {$method}"
            ));
        }

        // Get params (default to empty array)
        $params = $request['params'] ?? [];
        if (!is_array($params)) {
            if ($isNotification) {
                return null;
            }
            return $this->encodeResponse($this->createErrorResponse(
                $id,
                self::INVALID_PARAMS,
                'Invalid params: must be array or object'
            ));
        }

        // Execute the method
        try {
            $handler = $this->registry->get($method);
            $result = $handler->execute($params);

            // Notifications don't get responses
            if ($isNotification) {
                return null;
            }

            return $this->encodeResponse($this->createSuccessResponse($id, $result));
        } catch (RpcException $e) {
            $this->logger->warning('RPC method error', [
                'method' => $method,
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);

            if ($isNotification) {
                return null;
            }

            return $this->encodeResponse($this->createErrorResponse(
                $id,
                $e->getCode(),
                $e->getMessage(),
                $e->getData()
            ));
        } catch (\Throwable $e) {
            $this->logger->error('Unexpected RPC error', [
                'method' => $method,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            if ($isNotification) {
                return null;
            }

            return $this->encodeResponse($this->createErrorResponse(
                $id,
                self::INTERNAL_ERROR,
                'Internal error'
            ));
        }
    }

    /**
     * Handle a batch of JSON-RPC requests.
     */
    private function handleBatch(array $requests): ?string
    {
        if (empty($requests)) {
            return $this->encodeResponse($this->createErrorResponse(
                null,
                self::INVALID_REQUEST,
                'Invalid Request: Empty batch'
            ));
        }

        $responses = [];

        foreach ($requests as $request) {
            $response = $this->handleSingle($request);
            if ($response !== null) {
                $responses[] = json_decode($response, true);
            }
        }

        // If all requests were notifications, return nothing
        if (empty($responses)) {
            return null;
        }

        return $this->encodeResponse($responses);
    }

    /**
     * Check if the decoded request is a batch request.
     */
    private function isBatchRequest(mixed $decoded): bool
    {
        return is_array($decoded) && !empty($decoded) && array_is_list($decoded);
    }

    /**
     * Create a success response structure.
     */
    private function createSuccessResponse(mixed $id, mixed $result): array
    {
        return [
            'jsonrpc' => self::JSON_RPC_VERSION,
            'result' => $result,
            'id' => $id,
        ];
    }

    /**
     * Create an error response structure.
     */
    private function createErrorResponse(
        mixed $id,
        int $code,
        string $message,
        ?array $data = null
    ): array {
        $error = [
            'code' => $code,
            'message' => $message,
        ];

        if ($data !== null) {
            $error['data'] = $data;
        }

        return [
            'jsonrpc' => self::JSON_RPC_VERSION,
            'error' => $error,
            'id' => $id,
        ];
    }

    /**
     * Encode response to JSON.
     */
    private function encodeResponse(array $response): string
    {
        return json_encode($response, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}