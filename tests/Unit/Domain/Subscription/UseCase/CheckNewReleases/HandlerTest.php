<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Subscription\UseCase\CheckNewReleases;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\Service\GitHubApiException;
use App\Domain\Subscription\Service\GitHubRepositoryChecker;
use App\Domain\Subscription\Service\ReleaseNotificationSender;
use App\Domain\Subscription\UseCase\CheckNewReleases\Command;
use App\Domain\Subscription\UseCase\CheckNewReleases\Handler;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class HandlerTest extends TestCase
{
    private SubscriptionRepository|MockObject $subscriptionRepository;
    private GitHubRepositoryChecker|MockObject $gitHubChecker;
    private ReleaseNotificationSender|MockObject $notificationSender;
    private LoggerInterface|MockObject $logger;
    private Handler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subscriptionRepository = $this->createMock(SubscriptionRepository::class);
        $this->gitHubChecker = $this->createMock(GitHubRepositoryChecker::class);
        $this->notificationSender = $this->createMock(ReleaseNotificationSender::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->handler = new Handler(
            $this->subscriptionRepository,
            $this->gitHubChecker,
            $this->notificationSender,
            $this->logger,
        );
    }

    public function testNewReleaseNotifiesSubscribers(): void
    {
        $repo = Repo::fromString('owner/repo');

        $subscription = Subscription::create(
            Id::next(),
            new Email('user@example.com'),
            $repo,
            'confirm-token',
            'unsub-token',
        );
        $subscription->confirm();

        $this->subscriptionRepository
            ->method('findDistinctActiveRepos')
            ->willReturn([$repo]);

        $this->subscriptionRepository
            ->method('findActiveByRepo')
            ->with($repo)
            ->willReturn([$subscription]);

        $this->gitHubChecker
            ->expects($this->once())
            ->method('getLatestReleaseTag')
            ->with($repo)
            ->willReturn('v1.0.0');

        $this->notificationSender
            ->expects($this->once())
            ->method('send')
            ->with(
                $this->callback(fn(Email $e) => $e->getValue() === 'user@example.com'),
                $repo,
                'v1.0.0',
                'unsub-token',
            );

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(function (Subscription $sub) {
                return $sub->getLastSeenTag() === 'v1.0.0';
            }));

        $this->handler->handle(new Command());
    }

    public function testSameTagDoesNotNotify(): void
    {
        $repo = Repo::fromString('owner/repo');

        $subscription = Subscription::create(
            Id::next(),
            new Email('user@example.com'),
            $repo,
            'confirm-token',
            'unsub-token',
        );
        $subscription->confirm();
        $subscription->updateLastSeenTag('v1.0.0');

        $this->subscriptionRepository
            ->method('findDistinctActiveRepos')
            ->willReturn([$repo]);

        $this->subscriptionRepository
            ->method('findActiveByRepo')
            ->willReturn([$subscription]);

        $this->gitHubChecker
            ->method('getLatestReleaseTag')
            ->willReturn('v1.0.0');

        $this->notificationSender
            ->expects($this->never())
            ->method('send');

        $this->subscriptionRepository
            ->expects($this->never())
            ->method('save');

        $this->handler->handle(new Command());
    }

    public function testNoReleasesDoesNotNotify(): void
    {
        $repo = Repo::fromString('owner/repo');

        $this->subscriptionRepository
            ->method('findDistinctActiveRepos')
            ->willReturn([$repo]);

        $this->gitHubChecker
            ->method('getLatestReleaseTag')
            ->willReturn(null);

        $this->notificationSender
            ->expects($this->never())
            ->method('send');

        $this->subscriptionRepository
            ->expects($this->never())
            ->method('findActiveByRepo');

        $this->handler->handle(new Command());
    }

    public function testRateLimitStopsCheckingRemainingRepos(): void
    {
        $repo1 = Repo::fromString('owner/repo1');
        $repo2 = Repo::fromString('owner/repo2');

        $this->subscriptionRepository
            ->method('findDistinctActiveRepos')
            ->willReturn([$repo1, $repo2]);

        $this->gitHubChecker
            ->expects($this->once())
            ->method('getLatestReleaseTag')
            ->with($repo1)
            ->willThrowException(GitHubApiException::rateLimited(3600));

        $this->notificationSender
            ->expects($this->never())
            ->method('send');

        $this->handler->handle(new Command());
    }

    public function testMultipleSubscribersForSameRepoAllNotified(): void
    {
        $repo = Repo::fromString('owner/repo');

        $sub1 = Subscription::create(
            Id::next(),
            new Email('user1@example.com'),
            $repo,
            'confirm1',
            'unsub1',
        );
        $sub1->confirm();

        $sub2 = Subscription::create(
            Id::next(),
            new Email('user2@example.com'),
            $repo,
            'confirm2',
            'unsub2',
        );
        $sub2->confirm();

        $this->subscriptionRepository
            ->method('findDistinctActiveRepos')
            ->willReturn([$repo]);

        $this->subscriptionRepository
            ->method('findActiveByRepo')
            ->willReturn([$sub1, $sub2]);

        $this->gitHubChecker
            ->method('getLatestReleaseTag')
            ->willReturn('v2.0.0');

        $this->notificationSender
            ->expects($this->exactly(2))
            ->method('send');

        $this->subscriptionRepository
            ->expects($this->exactly(2))
            ->method('save');

        $this->handler->handle(new Command());
    }

    public function testPartialFailureDoesNotStopOtherNotifications(): void
    {
        $repo = Repo::fromString('owner/repo');

        $sub1 = Subscription::create(
            Id::next(),
            new Email('fail@example.com'),
            $repo,
            'confirm1',
            'unsub1',
        );
        $sub1->confirm();

        $sub2 = Subscription::create(
            Id::next(),
            new Email('success@example.com'),
            $repo,
            'confirm2',
            'unsub2',
        );
        $sub2->confirm();

        $this->subscriptionRepository
            ->method('findDistinctActiveRepos')
            ->willReturn([$repo]);

        $this->subscriptionRepository
            ->method('findActiveByRepo')
            ->willReturn([$sub1, $sub2]);

        $this->gitHubChecker
            ->method('getLatestReleaseTag')
            ->willReturn('v3.0.0');

        $callCount = 0;
        $this->notificationSender
            ->expects($this->exactly(2))
            ->method('send')
            ->willReturnCallback(function () use (&$callCount): void {
                $callCount++;
                if ($callCount === 1) {
                    throw new \RuntimeException('Mail server down');
                }
            });

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('save');

        $this->handler->handle(new Command());

        $this->assertNull($sub1->getLastSeenTag());
        $this->assertEquals('v3.0.0', $sub2->getLastSeenTag());
    }

    public function testGenericGitHubErrorSkipsRepoButContinues(): void
    {
        $repo1 = Repo::fromString('owner/repo1');
        $repo2 = Repo::fromString('owner/repo2');

        $sub2 = Subscription::create(
            Id::next(),
            new Email('user@example.com'),
            $repo2,
            'confirm',
            'unsub',
        );
        $sub2->confirm();

        $this->subscriptionRepository
            ->method('findDistinctActiveRepos')
            ->willReturn([$repo1, $repo2]);

        $this->subscriptionRepository
            ->method('findActiveByRepo')
            ->with($repo2)
            ->willReturn([$sub2]);

        $this->gitHubChecker
            ->expects($this->exactly(2))
            ->method('getLatestReleaseTag')
            ->willReturnCallback(function (Repo $repo): ?string {
                if ($repo->toString() === 'owner/repo1') {
                    throw new GitHubApiException('GitHub API error: HTTP 500 for repository "owner/repo1"');
                }
                return 'v1.0.0';
            });

        // Only repo2's subscriber should be notified
        $this->notificationSender
            ->expects($this->once())
            ->method('send');

        $this->handler->handle(new Command());
    }

    public function testNewReleaseUpdatesLastSeenTag(): void
    {
        $repo = Repo::fromString('owner/repo');

        $subscription = Subscription::create(
            Id::next(),
            new Email('user@example.com'),
            $repo,
            'confirm-token',
            'unsub-token',
        );
        $subscription->confirm();
        $subscription->updateLastSeenTag('v1.0.0');

        $this->subscriptionRepository
            ->method('findDistinctActiveRepos')
            ->willReturn([$repo]);

        $this->subscriptionRepository
            ->method('findActiveByRepo')
            ->willReturn([$subscription]);

        $this->gitHubChecker
            ->method('getLatestReleaseTag')
            ->willReturn('v2.0.0');

        $this->notificationSender
            ->expects($this->once())
            ->method('send');

        $this->subscriptionRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(fn(Subscription $s) => $s->getLastSeenTag() === 'v2.0.0'));

        $this->handler->handle(new Command());
    }
}