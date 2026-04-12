<?php

declare(strict_types=1);

namespace App\Application\JsonRpc\Method;

use App\Application\JsonRpc\RpcMethodInterface;
use App\Application\JsonRpc\ValidationException;
use App\ReadModel\Subscription\SubscriptionFetcher;

class GetSubscriptionsMethod implements RpcMethodInterface
{
    public function __construct(
        private readonly SubscriptionFetcher $fetcher
    ) {
    }

    public function getName(): string
    {
        return 'subscription.list';
    }

    public function execute(array $params): array
    {
        if (empty($params['email'])) {
            throw new ValidationException(['email' => ['Email is required']]);
        }

        $email = $params['email'];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException(['email' => ['Invalid email format']]);
        }

        $subscriptions = $this->fetcher->getActiveByEmail(mb_strtolower($email));

        return [
            'subscriptions' => $subscriptions,
            'total' => count($subscriptions),
        ];
    }
}