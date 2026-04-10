<?php

declare(strict_types=1);

namespace App\Infrastructure\GitHub;

use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Service\GitHubApiException;
use App\Domain\Subscription\Service\GitHubRepositoryChecker;
use App\Domain\Subscription\Service\RepositoryNotFoundException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use Psr\Log\LoggerInterface;

class HttpGitHubRepositoryChecker implements GitHubRepositoryChecker
{
    private const BASE_URL = 'https://api.github.com';

    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function ensureExists(Repo $repo): void
    {
        $url = sprintf('%s/repos/%s', self::BASE_URL, $repo->toString());
        $response = $this->request($url);

        if ($response['statusCode'] === 404) {
            throw new RepositoryNotFoundException($repo->toString());
        }

        if ($response['statusCode'] === 429) {
            $retryAfter = $this->parseRetryAfter($response['headers']);
            throw GitHubApiException::rateLimited($retryAfter);
        }

        if ($response['statusCode'] < 200 || $response['statusCode'] >= 300) {
            throw new GitHubApiException(
                sprintf('GitHub API error: HTTP %d for repository "%s"', $response['statusCode'], $repo->toString())
            );
        }
    }

    public function getLatestReleaseTag(Repo $repo): ?string
    {
        $url = sprintf('%s/repos/%s/releases/latest', self::BASE_URL, $repo->toString());
        $response = $this->request($url);

        if ($response['statusCode'] === 404) {
            return null;
        }

        if ($response['statusCode'] === 429) {
            $retryAfter = $this->parseRetryAfter($response['headers']);
            throw GitHubApiException::rateLimited($retryAfter);
        }

        if ($response['statusCode'] < 200 || $response['statusCode'] >= 300) {
            throw new GitHubApiException(
                sprintf('GitHub API error: HTTP %d for repository "%s"', $response['statusCode'], $repo->toString())
            );
        }

        $data = json_decode($response['body'], true);

        return $data['tag_name'] ?? null;
    }

    private function request(string $url): array
    {
        try {
            $response = $this->httpClient->request('GET', $url, [
                'http_errors' => false,
                'timeout' => 10,
                'connect_timeout' => 5,
            ]);
        } catch (ConnectException $e) {
            $this->logger->error('GitHub API connection failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
            throw new GitHubApiException(
                sprintf('GitHub API connection failed: %s', $e->getMessage()),
                0,
                $e
            );
        }

        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();
        $headers = $this->flattenHeaders($response->getHeaders());

        $this->logger->debug('GitHub API response', [
            'url' => $url,
            'statusCode' => $statusCode,
            'rateLimitRemaining' => $headers['x-ratelimit-remaining'] ?? 'N/A',
        ]);

        return [
            'statusCode' => $statusCode,
            'headers' => $headers,
            'body' => $body,
        ];
    }

    private function flattenHeaders(array $headers): array
    {
        $flat = [];
        foreach ($headers as $name => $values) {
            $flat[strtolower($name)] = implode(', ', $values);
        }

        return $flat;
    }

    private function parseRetryAfter(array $headers): int
    {
        if (isset($headers['retry-after'])) {
            return (int) $headers['retry-after'];
        }

        if (isset($headers['x-ratelimit-reset'])) {
            $resetTime = (int) $headers['x-ratelimit-reset'];
            return max(0, $resetTime - time());
        }

        return 60;
    }
}