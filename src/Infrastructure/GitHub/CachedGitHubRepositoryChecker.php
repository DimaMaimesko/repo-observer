<?php

declare(strict_types=1);

namespace App\Infrastructure\GitHub;

use App\Domain\Subscription\Service\GitHubRepositoryChecker;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Contracts\Cache\ItemInterface;
use \App\Domain\Subscription\Entity\Repo;

final class CachedGitHubRepositoryChecker implements GitHubRepositoryChecker
{
    private const CACHE_TTL = 600; // 10 minutes in seconds

    public function __construct(
        private readonly GitHubRepositoryChecker $inner,
        private readonly RedisAdapter $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function ensureExists(Repo $repo): void
    {
        $key = $this->getCacheKey('exists', $repo);

        try {
            $this->cache->get($key, function (ItemInterface $item) use ($repo): bool {
                $item->expiresAfter(self::CACHE_TTL);

                $this->logger->debug('GitHub API cache miss for ensureExists', [
                    'repo' => $repo->toString(),
                ]);

                $this->inner->ensureExists($repo);

                return true;
            });
        } catch (\Throwable $e) {
            $this->cache->delete($key);
            throw $e;
        }
    }

    public function getLatestReleaseTag(Repo $repo): ?string
    {
        $key = $this->getCacheKey('release', $repo);

        try {
            return $this->cache->get($key, function (ItemInterface $item) use ($repo): ?string {
                $item->expiresAfter(self::CACHE_TTL);

                $this->logger->debug('GitHub API cache miss for getLatestReleaseTag', [
                    'repo' => $repo->toString(),
                ]);

                return $this->inner->getLatestReleaseTag($repo);
            });
        } catch (\Throwable $e) {
            $this->cache->delete($key);
            throw $e;
        }
    }

    private function getCacheKey(string $operation, Repo $repo): string
    {
        return sprintf('github.%s.%s', $operation, str_replace('/', '.', $repo->toString()));
    }
}