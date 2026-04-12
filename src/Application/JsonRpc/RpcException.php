<?php

declare(strict_types=1);

namespace App\Application\JsonRpc;

use Exception;

/**
 * Base exception for RPC errors.
 * JSON-RPC 2.0 error codes:
 * -32700: Parse error
 * -32600: Invalid Request
 * -32601: Method not found
 * -32602: Invalid params
 * -32603: Internal error
 * -32000 to -32099: Server error (reserved for implementation-defined errors)
 */
class RpcException extends Exception
{
    public const INVALID_PARAMS = -32602;
    public const INTERNAL_ERROR = -32603;

    // Custom application error codes (-32000 to -32099)
    public const VALIDATION_ERROR = -32001;
    public const NOT_FOUND = -32002;
    public const ALREADY_EXISTS = -32003;
    public const EXTERNAL_SERVICE_ERROR = -32004;
    public const RATE_LIMITED = -32005;

    private ?array $data;

    public function __construct(
        string $message,
        int $code = self::INTERNAL_ERROR,
        ?array $data = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->data = $data;
    }

    public function getData(): ?array
    {
        return $this->data;
    }
}