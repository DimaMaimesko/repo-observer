<?php

namespace Tests\Unit\Domain\Subscription\UseCase\Subscribe;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\Service\ConfirmTokenGenerator;
use App\Domain\Subscription\Service\ConfirmTokenSender;
use App\Domain\Subscription\UseCase\Subscribe\Command;
use DomainException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use App\Domain\Subscription\UseCase\Subscribe\Handler;

class HandlerTest extends TestCase
{
    private SubscriptionRepository|MockObject $subscriptionRepository;
    private ConfirmTokenGenerator|MockObject $tokenGenerator;
    private ConfirmTokenSender|MockObject $tokenSender;
    private Handler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subscriptionRepository = $this->createMock(SubscriptionRepository::class);
        $this->tokenGenerator = $this->createMock(ConfirmTokenGenerator::class);
        $this->tokenSender = $this->createMock(ConfirmTokenSender::class);

        $this->handler = new Handler(
            $this->subscriptionRepository,
            $this->tokenGenerator,
            $this->tokenSender
        );
    }

    public function testSuccessfulSubscription(): void
    {
        $command = new Command();
        $command->email = 'test@example.com';
        $command->repo = 'owner/repo';

        $expectedToken = 'unique-generated-token';

        $this->tokenGenerator
            ->expects($this->exactly(2))
            ->method('generate')
            ->willReturnOnConsecutiveCalls($expectedToken, 'unsubscribe-token');

        $this->subscriptionRepository
            ->method('hasByEmailAndRepo')
            ->willReturn(false);

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(function (Subscription $sub) use ($expectedToken) {
                return $sub->getConfirmToken() === $expectedToken;
            }));

        $this->tokenSender
            ->expects($this->once())
            ->method('send')
            ->with(
                $this->anything(),
                $expectedToken
            );

        $this->handler->handle($command);
    }

    public function testSubscriptionAlreadyExists(): void
    {
        $command = new Command();
        $command->email = 'existing@example.com';
        $command->repo = 'owner/repository';

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('hasByEmailAndRepo')
            ->willReturn(true);

        $this->tokenGenerator
            ->expects($this->never())
            ->method('generate');

        $this->subscriptionRepository
            ->expects($this->never())
            ->method('save');

        $this->tokenSender
            ->expects($this->never())
            ->method('send');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Subscription with this email and repository already exists.');

        $this->handler->handle($command);
    }


    public function testInvalidEmailThrowsException(): void
    {
        $command = new Command();
        $command->email = 'invalid-email';
        $command->repo = 'owner/repo';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Incorrect email.');

        $this->handler->handle($command);
    }

    public function testInvalidRepositoryFormatThrowsException(): void
    {
        $command = new Command();
        $command->email = 'test@example.com';
        $command->repo = 'invalid-repo-format';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid repository format. Expected format: owner/repo');

        $this->handler->handle($command);
    }

    public function testEmptyEmailThrowsException(): void
    {
        $command = new Command();
        $command->email = '';
        $command->repo = 'owner/repo';

        $this->expectException(\InvalidArgumentException::class);

        $this->handler->handle($command);
    }

    public function testEmptyRepositoryThrowsException(): void
    {
        $command = new Command();
        $command->email = 'test@example.com';
        $command->repo = '';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Repo cannot be empty');

        $this->handler->handle($command);
    }

    public function testConfirmTokenIsGeneratedAndUsed(): void
    {
        $command = new Command();
        $command->email = 'test@example.com';
        $command->repo = 'owner/repo';

        $expectedToken = 'unique-generated-token';

        $this->tokenGenerator
            ->expects($this->exactly(2))
            ->method('generate')
            ->willReturnOnConsecutiveCalls($expectedToken, 'unsubscribe-token');

        $this->subscriptionRepository
            ->method('hasByEmailAndRepo')
            ->willReturn(false);

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(function (Subscription $sub) use ($expectedToken) {
                return $sub->getConfirmToken() === $expectedToken;
            }));

        $this->tokenSender
            ->expects($this->once())
            ->method('send')
            ->with(
                $this->anything(),
                $expectedToken
            );

        $this->handler->handle($command);
    }
}
