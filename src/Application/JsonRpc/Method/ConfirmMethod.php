<?php

declare(strict_types=1);

namespace App\Application\JsonRpc\Method;

use App\Application\JsonRpc\NotFoundException;
use App\Application\JsonRpc\RpcMethodInterface;
use App\Application\JsonRpc\ValidationException;
use App\Domain\Subscription\UseCase\Confirm\Command;
use App\Domain\Subscription\UseCase\Confirm\Handler;

class ConfirmMethod implements RpcMethodInterface
{
    public function __construct(
        private readonly Handler $handler
    ) {
    }

    public function getName(): string
    {
        return 'subscription.confirm';
    }

    public function execute(array $params): array
    {
        if (empty($params['token'])) {
            throw new ValidationException(['token' => ['Token is required']]);
        }

        try {
            $command = new Command($params['token']);
            $this->handler->handle($command);

            return [
                'success' => true,
                'message' => 'Subscription confirmed successfully.',
            ];
        } catch (\DomainException $e) {
            throw new NotFoundException($e->getMessage());
        }
    }
}