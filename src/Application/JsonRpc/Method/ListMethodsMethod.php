<?php

declare(strict_types=1);

namespace App\Application\JsonRpc\Method;

use App\Application\JsonRpc\MethodRegistry;
use App\Application\JsonRpc\RpcMethodInterface;

/**
 * System method to list all available RPC methods.
 * Useful for API discovery and documentation.
 */
class ListMethodsMethod implements RpcMethodInterface
{
    public function __construct(
        private readonly MethodRegistry $registry
    ) {
    }

    public function getName(): string
    {
        return 'system.listMethods';
    }

    public function execute(array $params): array
    {
        return [
            'methods' => $this->registry->getAllMethodNames(),
        ];
    }
}