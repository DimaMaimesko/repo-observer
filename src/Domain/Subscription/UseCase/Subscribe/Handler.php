<?php

declare(strict_types=1);

namespace App\Domain\Subscription\UseCase\Subscribe;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\Service\ConfirmTokenGenerator;
use App\Domain\Subscription\Service\ConfirmTokenSender;
use App\Domain\Subscription\Service\GitHubRepositoryChecker;

class Handler
{

    public function __construct(
        protected SubscriptionRepository $subscriptions,
        protected ConfirmTokenGenerator $generator,
        protected ConfirmTokenSender $sender,
        protected GitHubRepositoryChecker $gitHubChecker,
    ) {
    }

    public function handle(Command $command): void
    {
        $email = new Email($command->email);

        $repo = Repo::fromString($command->repo);

        if ($this->subscriptions->hasByEmailAndRepo($email, $repo)) {
            throw new \DomainException('Subscription with this email and repository already exists.');
        }

        $this->gitHubChecker->ensureExists($repo);

        $confirmToken = $this->generator->generate();
        $unsubscribeToken = $this->generator->generate();

        $subscription = Subscription::create(
            Id::next(),
            $email,
            $repo,
            $confirmToken,
            $unsubscribeToken,
        );

        $this->subscriptions->save($subscription);

        $this->sender->send($email, $confirmToken);
    }
}