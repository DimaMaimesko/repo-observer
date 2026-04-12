<?php

declare(strict_types=1);

namespace App\Application\JsonRpc;

use Psr\Container\ContainerInterface;

/**
 * Registry that maps RPC method names to their handlers.
 */
class MethodRegistry
{
    /** @var array<string, class-string<RpcMethodInterface>> */
    private array $methods = [];

    public function __construct(
        private readonly ContainerInterface $container
    ) {
    }

    /**
     * Register an RPC method handler.
     *
     * @param class-string<RpcMethodInterface> $handlerClass
     */
    public function register(string $methodName, string $handlerClass): self
    {
        $this->methods[$methodName] = $handlerClass;
        return $this;
    }

    /**
     * Check if a method is registered.
     */
    public function has(string $methodName): bool
    {
        return isset($this->methods[$methodName]);
    }

    /**
     * Get the handler instance for a method.
     */
    public function get(string $methodName): RpcMethodInterface
    {
        if (!$this->has($methodName)) {
            throw new \InvalidArgumentException("Method '{$methodName}' is not registered");
        }

        return $this->container->get($this->methods[$methodName]);
    }

    /**
     * Get all registered method names.
     *
     * @return string[]
     */
    public function getAllMethodNames(): array
    {
        return array_keys($this->methods);
    }
}