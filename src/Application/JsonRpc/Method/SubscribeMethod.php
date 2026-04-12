<?php

declare(strict_types=1);

namespace App\Application\JsonRpc\Method;

use App\Application\JsonRpc\NotFoundException;
use App\Application\JsonRpc\RpcException;
use App\Application\JsonRpc\RpcMethodInterface;
use App\Application\JsonRpc\ValidationException;
use App\Domain\Subscription\Service\GitHubApiException;
use App\Domain\Subscription\Service\RepositoryNotFoundException;
use App\Domain\Subscription\UseCase\Subscribe\Command;
use App\Domain\Subscription\UseCase\Subscribe\Handler;
use InvalidArgumentException;

class SubscribeMethod implements RpcMethodInterface
{
    public function __construct(
        private readonly Handler $handler
    ) {
    }

    public function getName(): string
    {
        return 'subscription.subscribe';
    }

    public function execute(array $params): array
    {
        // Validate required parameters
        $errors = [];

        if (empty($params['email'])) {
            $errors['email'] = ['Email is required'];
        } elseif (!filter_var($params['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = ['Invalid email format'];
        }

        if (empty($params['repo'])) {
            $errors['repo'] = ['Repository is required'];
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        try {
            $command = new Command($params['email'], $params['repo']);
            $this->handler->handle($command);

            return [
                'success' => true,
                'message' => 'Subscription successful. Confirmation email sent.',
            ];
        } catch (InvalidArgumentException $e) {
            throw new ValidationException(['general' => [$e->getMessage()]]);
        } catch (RepositoryNotFoundException $e) {
            throw new NotFoundException($e->getMessage());
        } catch (GitHubApiException $e) {
            $data = ['retry_after' => $e->getRetryAfterSeconds()];
            throw new RpcException(
                $e->getMessage(),
                RpcException::RATE_LIMITED,
                $e->getRetryAfterSeconds() > 0 ? $data : null
            );
        } catch (\DomainException $e) {
            throw new RpcException(
                $e->getMessage(),
                RpcException::ALREADY_EXISTS
            );
        }
    }
}