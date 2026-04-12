<?php

declare(strict_types=1);

namespace App\Application\JsonRpc;

class NotFoundException extends RpcException
{
    public function __construct(string $message = 'Resource not found')
    {
        parent::__construct($message, self::NOT_FOUND);
    }
}