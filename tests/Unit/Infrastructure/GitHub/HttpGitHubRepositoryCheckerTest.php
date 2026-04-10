<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\GitHub;

use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Service\GitHubApiException;
use App\Domain\Subscription\Service\RepositoryNotFoundException;
use App\Infrastructure\GitHub\HttpGitHubRepositoryChecker;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class HttpGitHubRepositoryCheckerTest extends TestCase
{
    private ClientInterface|MockObject $httpClient;
    private HttpGitHubRepositoryChecker $checker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->httpClient = $this->createMock(ClientInterface::class);
        $this->checker = new HttpGitHubRepositoryChecker(
            $this->httpClient,
            new NullLogger(),
        );
    }


    public function testEnsureExistsWithValidRepo(): void
    {
        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->willReturn(new Response(200, [], '{"full_name":"golang/go"}'));

        $this->checker->ensureExists(Repo::fromString('golang/go'));
        $this->addToAssertionCount(1);
    }

    public function testEnsureExistsThrowsNotFoundForMissingRepo(): void
    {
        $this->httpClient
            ->method('request')
            ->willReturn(new Response(404, [], '{"message":"Not Found"}'));

        $this->expectException(RepositoryNotFoundException::class);
        $this->expectExceptionMessage('Repository "owner/nonexistent" not found on GitHub.');

        $this->checker->ensureExists(Repo::fromString('owner/nonexistent'));
    }

    public function testEnsureExistsThrowsRateLimitedWithRetryAfterHeader(): void
    {
        $this->httpClient
            ->method('request')
            ->willReturn(new Response(429, ['Retry-After' => '120'], ''));

        try {
            $this->checker->ensureExists(Repo::fromString('owner/repo'));
            $this->fail('Expected GitHubApiException');
        } catch (GitHubApiException $e) {
            $this->assertEquals(120, $e->getRetryAfterSeconds());
            $this->assertStringContainsString('rate limit', strtolower($e->getMessage()));
        }
    }

    public function testEnsureExistsThrowsRateLimitedWithResetHeader(): void
    {
        $resetTime = time() + 300;

        $this->httpClient
            ->method('request')
            ->willReturn(new Response(429, ['X-RateLimit-Reset' => (string) $resetTime], ''));

        try {
            $this->checker->ensureExists(Repo::fromString('owner/repo'));
            $this->fail('Expected GitHubApiException');
        } catch (GitHubApiException $e) {
            $this->assertGreaterThan(0, $e->getRetryAfterSeconds());
            $this->assertLessThanOrEqual(300, $e->getRetryAfterSeconds());
        }
    }


    public function testGetLatestReleaseTagReturnsTag(): void
    {
        $this->httpClient
            ->method('request')
            ->willReturn(new Response(200, [], json_encode(['tag_name' => 'v1.2.3'])));

        $tag = $this->checker->getLatestReleaseTag(Repo::fromString('owner/repo'));

        $this->assertEquals('v1.2.3', $tag);
    }

    public function testGetLatestReleaseTagReturnsNullWhenNoReleases(): void
    {
        $this->httpClient
            ->method('request')
            ->willReturn(new Response(404, [], '{"message":"Not Found"}'));

        $tag = $this->checker->getLatestReleaseTag(Repo::fromString('owner/repo'));

        $this->assertNull($tag);
    }

    public function testGetLatestReleaseTagReturnsNullWhenMissingTagName(): void
    {
        $this->httpClient
            ->method('request')
            ->willReturn(new Response(200, [], json_encode(['name' => 'Release 1'])));

        $tag = $this->checker->getLatestReleaseTag(Repo::fromString('owner/repo'));

        $this->assertNull($tag);
    }

    public function testGetLatestReleaseTagThrowsOnRateLimit(): void
    {
        $this->httpClient
            ->method('request')
            ->willReturn(new Response(429, ['Retry-After' => '60'], ''));

        $this->expectException(GitHubApiException::class);

        $this->checker->getLatestReleaseTag(Repo::fromString('owner/repo'));
    }

    public function testGetLatestReleaseTagThrowsOnServerError(): void
    {
        $this->httpClient
            ->method('request')
            ->willReturn(new Response(503, [], ''));

        $this->expectException(GitHubApiException::class);
        $this->expectExceptionMessage('GitHub API error: HTTP 503');

        $this->checker->getLatestReleaseTag(Repo::fromString('owner/repo'));
    }
}