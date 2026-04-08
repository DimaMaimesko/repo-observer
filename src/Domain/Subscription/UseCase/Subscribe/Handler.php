<?php

declare(strict_types=1);

namespace App\Model\User\UseCase\Create;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repository;
use App\Domain\Subscription\Entity\Subscription;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\UseCase\Subscribe\Command;
use App\Domain\User\Service\ConfirmTokenGenerator;
use App\Model\User\Service\ConfirmTokenSender;

class Handler
{

    public function __construct(
        protected SubscriptionRepository $subscriptions,
        protected ConfirmTokenGenerator $generator,
        protected ConfirmTokenSender $sender,
    ) {
    }

    public function handle(Command $command): void
    {
        $email = new Email($command->email);

        $repo = Repository::fromString($command->repo);

        $confirmToken = $this->generator->generate();

        if ($this->subscriptions->hasByEmailAndRepo($email, $repo)) {
            throw new \DomainException('Subscription with this email and repository already exists.');
        }

        $subscription = Subscription::create(
            Id::next(),
            $email,
            $repo,
            $confirmToken,
        );

        $this->subscriptions->save($subscription);

        $this->sender->send($email, $confirmToken);
    }
}
