<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Subscription\UseCase\Confirm;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\UseCase\Confirm\Command;
use App\Domain\Subscription\UseCase\Confirm\Handler;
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

    public function testSuccessfulConfirmation(): void
    {
        $token = 'valid-token-123';
        $command = new Command($token);

        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            $token,
            $token
        );

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('findByConfirmToken')
            ->with($token)
            ->willReturn($subscription);

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(function (Subscription $sub) {
                return $sub->isConfirmed() === true;
            }));

        $this->handler->handle($command);

        $this->assertTrue($subscription->isConfirmed());
    }

    public function testConfirmWithInvalidTokenThrowsException(): void
    {
        $token = 'invalid-token';
        $command = new Command($token);

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('findByConfirmToken')
            ->with('invalid-token')
            ->willReturn(null);

        $this->subscriptionRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Incorrect or confirmed token.');

        $this->handler->handle($command);
    }

    public function testConfirmAlreadyConfirmedSubscriptionThrowsException(): void
    {
        $token = 'already-used-token';
        $command = new Command($token);


        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            $token,
            $token
        );

        $subscription->confirm();

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('findByConfirmToken')
            ->with('already-used-token')
            ->willReturn($subscription);

        $this->subscriptionRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Subscription is already confirmed');

        $this->handler->handle($command);
    }

    public function testConfirmationUpdatesSubscriptionState(): void
    {
        $token = 'test-token';
        $command = new Command($token);

        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            $token,
            $token
        );

        $this->subscriptionRepository
            ->method('findByConfirmToken')
            ->willReturn($subscription);

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('save')
            ->with($subscription);

        $this->handler->handle($command);

        $this->assertTrue($subscription->isConfirmed());
    }



    public function testEmptyTokenThrowsException(): void
    {
        $command = new Command('');

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('findByConfirmToken')
            ->with('')
            ->willReturn(null);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Incorrect or confirmed token.');

        $this->handler->handle($command);
    }
}