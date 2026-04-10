<?php

declare(strict_types=1);

namespace App\Domain\Subscription\UseCase\Unsubscribe;

use App\Domain\Subscription\Entity\SubscriptionRepository;

class Handler
{
    public function __construct(
        protected SubscriptionRepository $subscriptions,
    ) {
    }

    public function handle(Command $command): void
    {
        $subscription = $this->subscriptions->findByUnsubscribeToken($command->token);

        if (!$subscription) {
            throw new \DomainException('Subscription not found');
        }

        $subscription->unsubscribe();

        $this->subscriptions->save($subscription);
    }
}
