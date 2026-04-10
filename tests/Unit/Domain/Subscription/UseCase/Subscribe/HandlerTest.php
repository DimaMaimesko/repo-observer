<?php

namespace Tests\Unit\Domain\Subscription\UseCase\Subscribe;

use App\Domain\Subscription\Entity\Subscription;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\Service\ConfirmTokenGenerator;
use App\Domain\Subscription\Service\ConfirmTokenSender;
use App\Domain\Subscription\Service\GitHubApiException;
use App\Domain\Subscription\Service\GitHubRepositoryChecker;
use App\Domain\Subscription\Service\RepositoryNotFoundException;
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
    private GitHubRepositoryChecker|MockObject $gitHubChecker;
    private Handler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subscriptionRepository = $this->createMock(SubscriptionRepository::class);
        $this->tokenGenerator = $this->createMock(ConfirmTokenGenerator::class);
        $this->tokenSender = $this->createMock(ConfirmTokenSender::class);
        $this->gitHubChecker = $this->createMock(GitHubRepositoryChecker::class);

        $this->handler = new Handler(
            $this->subscriptionRepository,
            $this->tokenGenerator,
            $this->tokenSender,
            $this->gitHubChecker,
        );
    }

    public function testSuccessfulSubscription(): void
    {
        $command = new Command('test@example.com', 'owner/repo');

        $expectedToken = 'unique-generated-token';

        $this->gitHubChecker
            ->expects($this->once())
            ->method('ensureExists');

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
        $command = new Command('test@example.com','owner/repo');

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('hasByEmailAndRepo')
            ->willReturn(true);

        $this->gitHubChecker
            ->expects($this->never())
            ->method('ensureExists');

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

    public function testRepositoryNotFoundOnGitHub(): void
    {
        $command = new Command('test@example.com', 'owner/nonexistent');

        $this->subscriptionRepository
            ->method('hasByEmailAndRepo')
            ->willReturn(false);

        $this->gitHubChecker
            ->expects($this->once())
            ->method('ensureExists')
            ->willThrowException(new RepositoryNotFoundException('owner/nonexistent'));

        $this->subscriptionRepository
            ->expects($this->never())
            ->method('save');

        $this->tokenSender
            ->expects($this->never())
            ->method('send');

        $this->expectException(RepositoryNotFoundException::class);
        $this->expectExceptionMessage('Repository "owner/nonexistent" not found on GitHub.');

        $this->handler->handle($command);
    }

    public function testGitHubApiRateLimitStopsSubscription(): void
    {
        $command = new Command('test@example.com', 'owner/repo');

        $this->subscriptionRepository
            ->method('hasByEmailAndRepo')
            ->willReturn(false);

        $this->gitHubChecker
            ->expects($this->once())
            ->method('ensureExists')
            ->willThrowException(GitHubApiException::rateLimited(3600));

        $this->subscriptionRepository
            ->expects($this->never())
            ->method('save');

        $this->tokenSender
            ->expects($this->never())
            ->method('send');

        $this->expectException(GitHubApiException::class);

        $this->handler->handle($command);
    }

    public function testGitHubApiGenericErrorStopsSubscription(): void
    {
        $command = new Command('test@example.com', 'owner/repo');

        $this->subscriptionRepository
            ->method('hasByEmailAndRepo')
            ->willReturn(false);

        $this->gitHubChecker
            ->expects($this->once())
            ->method('ensureExists')
            ->willThrowException(new GitHubApiException('GitHub API error: HTTP 500 for repository "owner/repo"'));

        $this->subscriptionRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(GitHubApiException::class);

        $this->handler->handle($command);
    }

    public function testInvalidEmailThrowsException(): void
    {
        $command = new Command('invalid-email','owner/repo');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Incorrect email.');

        $this->handler->handle($command);
    }

    public function testInvalidRepositoryFormatThrowsException(): void
    {
        $command = new Command('test@example.com', 'invalid-repo-format');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid repository format. Expected format: owner/repo');

        $this->handler->handle($command);
    }

    public function testEmptyEmailThrowsException(): void
    {
        $command = new Command('', 'owner/repo');

        $this->expectException(\InvalidArgumentException::class);

        $this->handler->handle($command);
    }

    public function testEmptyRepositoryThrowsException(): void
    {
        $command = new Command('test@example.com', '');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Repo cannot be empty');

        $this->handler->handle($command);
    }

    public function testConfirmTokenIsGeneratedAndUsed(): void
    {
        $command = new Command('test@example.com', 'owner/repo');

        $expectedToken = 'unique-generated-token';

        $this->gitHubChecker
            ->method('ensureExists');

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

    public function testGitHubCheckHappensAfterDuplicateCheck(): void
    {
        $command = new Command('test@example.com', 'owner/repo');

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('hasByEmailAndRepo')
            ->willReturn(true);

        // GitHub should never be called if subscription already exists
        $this->gitHubChecker
            ->expects($this->never())
            ->method('ensureExists');

        $this->expectException(DomainException::class);

        $this->handler->handle($command);
    }
}