<?php

declare(strict_types=1);

namespace App\Application\JsonRpc;

/**
 * Interface for JSON-RPC method handlers.
 * Each method handler implements a single RPC method.
 */
interface RpcMethodInterface
{
    /**
     * Returns the RPC method name (e.g., "subscription.subscribe")
     */
    public function getName(): string;

    /**
     * Execute the RPC method with given parameters.
     *
     * @param array<string, mixed> $params
     * @return mixed The result to be returned to the client
     * @throws RpcException On business logic errors
     */
    public function execute(array $params): mixed;
}