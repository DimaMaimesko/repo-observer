<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Subscription\UseCase\Unsubscribe;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\UseCase\Unsubscribe\Command;
use App\Domain\Subscription\UseCase\Unsubscribe\Handler;
use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class HandlerTest extends TestCase
{
    private SubscriptionRepository|MockObject $subscriptionRepository;
    private Handler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subscriptionRepository = $this->createMock(SubscriptionRepository::class);
        $this->handler = new Handler($this->subscriptionRepository);
    }

    public function testSuccessfulUnsubscribe(): void
    {
        $token = 'valid-unsubscribe-token-123';
        $command = new Command($token);

        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'confirm-token',
            $token
        );

        $subscription->confirm();

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('findByUnsubscribeToken')
            ->with($token)
            ->willReturn($subscription);

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(function (Subscription $sub) {
                return $sub->isDisabled();
            }));

        $this->handler->handle($command);

        $this->assertTrue($subscription->isDisabled());
        $this->assertFalse($subscription->isActive());
    }

    public function testUnsubscribeWithInvalidTokenThrowsException(): void
    {
        $token = 'invalid-token';
        $command = new Command($token);

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('findByUnsubscribeToken')
            ->with($token)
            ->willReturn(null);

        $this->subscriptionRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Subscription not found');

        $this->handler->handle($command);
    }

    public function testUnsubscribeAlreadyUnsubscribedThrowsException(): void
    {
        $token = 'already-used-token';
        $command = new Command($token);

        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'confirm-token',
            $token
        );

        $subscription->confirm();
        $subscription->unsubscribe();

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('findByUnsubscribeToken')
            ->with($token)
            ->willReturn($subscription);

        $this->subscriptionRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Subscription is already unsubscribed');

        $this->handler->handle($command);
    }

    public function testUnsubscribeUpdatesSubscriptionState(): void
    {
        $token = 'test-unsubscribe-token';
        $command = new Command($token);

        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'confirm-token',
            $token
        );

        $subscription->confirm();

        $this->subscriptionRepository
            ->method('findByUnsubscribeToken')
            ->willReturn($subscription);

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('save')
            ->with($subscription);

        $this->handler->handle($command);

        $this->assertTrue($subscription->isDisabled());
        $this->assertFalse($subscription->isActive());
        $this->assertFalse($subscription->isPending());
    }

    public function testUnsubscribeFromPendingSubscription(): void
    {
        $token = 'unsubscribe-token';
        $command = new Command($token);

        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'confirm-token',
            $token
        );

        $this->assertTrue($subscription->isPending());

        $this->subscriptionRepository
            ->method('findByUnsubscribeToken')
            ->willReturn($subscription);

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('save');

        $this->handler->handle($command);

        $this->assertTrue($subscription->isDisabled());
        $this->assertFalse($subscription->isPending());
    }
}