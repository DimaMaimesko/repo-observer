<?php

declare(strict_types=1);

namespace App\Domain\Subscription\UseCase\CheckNewReleases;

use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\Service\GitHubApiException;
use App\Domain\Subscription\Service\GitHubRepositoryChecker;
use App\Domain\Subscription\Service\ReleaseNotificationSender;
use Psr\Log\LoggerInterface;

class Handler
{
    public function __construct(
        private readonly SubscriptionRepository $subscriptions,
        private readonly GitHubRepositoryChecker $gitHubChecker,
        private readonly ReleaseNotificationSender $notificationSender,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function handle(Command $command): void
    {
        $repos = $this->subscriptions->findDistinctActiveRepos();

        $this->logger->info('Checking new releases', ['repoCount' => count($repos)]);

        foreach ($repos as $repo) {
            if (!$this->checkRepo($repo)) {
                break;
            }
        }
    }

    private function checkRepo(Repo $repo): bool
    {
        try {
            $latestTag = $this->gitHubChecker->getLatestReleaseTag($repo);
        } catch (GitHubApiException $e) {
            $this->logger->warning('GitHub API error while checking releases', [
                'repo' => $repo->toString(),
                'error' => $e->getMessage(),
                'retryAfter' => $e->getRetryAfterSeconds(),
            ]);

            if ($e->getRetryAfterSeconds() > 0) {
                $this->logger->info('Rate limited, stopping release check cycle.', [
                    'retryAfter' => $e->getRetryAfterSeconds(),
                ]);
                return false;
            }

            return true;
        }

        if ($latestTag === null) {
            $this->logger->debug('No releases found', ['repo' => $repo->toString()]);
            return true;
        }

        $activeSubscriptions = $this->subscriptions->findActiveByRepo($repo);

        foreach ($activeSubscriptions as $subscription) {
            if ($subscription->getLastSeenTag() === $latestTag) {
                continue;
            }

            try {
                $this->notificationSender->send(
                    $subscription->getEmail(),
                    $repo,
                    $latestTag,
                    $subscription->getUnsubscribeToken(),
                );

                $subscription->updateLastSeenTag($latestTag);
                $this->subscriptions->save($subscription);

                $this->logger->info('Release notification sent', [
                    'repo' => $repo->toString(),
                    'tag' => $latestTag,
                    'email' => $subscription->getEmail()->getValue(),
                ]);
            } catch (\Throwable $e) {
                $this->logger->error('Failed to send release notification', [
                    'repo' => $repo->toString(),
                    'tag' => $latestTag,
                    'email' => $subscription->getEmail()->getValue(),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return true;
    }
}