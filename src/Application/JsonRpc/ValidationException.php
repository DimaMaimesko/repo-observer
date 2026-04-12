<?php

declare(strict_types=1);

namespace App\Application\JsonRpc;

class ValidationException extends RpcException
{
    /**
     * @param array<string, string[]> $errors Field validation errors
     */
    public function __construct(array $errors)
    {
        parent::__construct(
            'Validation failed',
            self::VALIDATION_ERROR,
            ['errors' => $errors]
        );
    }
}