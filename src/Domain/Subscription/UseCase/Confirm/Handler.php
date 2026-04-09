<?php

declare(strict_types=1);

namespace App\Domain\Subscription\UseCase\Confirm;

use App\Domain\Subscription\Entity\SubscriptionRepository;

class Handler
{
    private $users;
    private $flusher;

    public function __construct(
        protected SubscriptionRepository $subscriptions,
    ) {
    }

    public function handle(Command $command): void
    {
        if (!$subscription = $this->subscriptions->findByConfirmToken($command->token)) {
            throw new \DomainException('Incorrect or confirmed token.');
        }

        $subscription->confirm();

        $this->subscriptions->save($subscription);
    }
}
