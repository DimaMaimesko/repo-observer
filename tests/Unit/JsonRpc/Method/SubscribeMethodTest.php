<?php

declare(strict_types=1);

namespace Tests\Unit\JsonRpc\Method;

use App\Application\JsonRpc\Method\SubscribeMethod;
use App\Application\JsonRpc\NotFoundException;
use App\Application\JsonRpc\RpcException;
use App\Application\JsonRpc\ValidationException;
use App\Domain\Subscription\Service\GitHubApiException;
use App\Domain\Subscription\Service\RepositoryNotFoundException;
use App\Domain\Subscription\UseCase\Subscribe\Handler;
use PHPUnit\Framework\TestCase;

class SubscribeMethodTest extends TestCase
{
    private Handler $handler;
    private SubscribeMethod $method;

    protected function setUp(): void
    {
        $this->handler = $this->createMock(Handler::class);
        $this->method = new SubscribeMethod($this->handler);
    }

    public function testGetName(): void
    {
        $this->assertEquals('subscription.subscribe', $this->method->getName());
    }

    public function testSuccessfulSubscription(): void
    {
        $this->handler->expects($this->once())
            ->method('handle')
            ->with($this->callback(function ($command) {
                return $command->email === 'test@example.com'
                    && $command->repo === 'owner/repo';
            }));

        $result = $this->method->execute([
            'email' => 'test@example.com',
            'repo' => 'owner/repo',
        ]);

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('Confirmation email sent', $result['message']);
    }

    public function testValidationErrorWhenEmailMissing(): void
    {
        $this->expectException(ValidationException::class);

        $this->method->execute([
            'repo' => 'owner/repo',
        ]);
    }

    public function testValidationErrorWhenRepoMissing(): void
    {
        $this->expectException(ValidationException::class);

        $this->method->execute([
            'email' => 'test@example.com',
        ]);
    }

    public function testValidationErrorWhenEmailInvalid(): void
    {
        $this->expectException(ValidationException::class);

        $this->method->execute([
            'email' => 'not-an-email',
            'repo' => 'owner/repo',
        ]);
    }

    public function testNotFoundWhenRepositoryDoesNotExist(): void
    {
        $this->handler->method('handle')
            ->willThrowException(new RepositoryNotFoundException('Repository not found'));

        $this->expectException(NotFoundException::class);

        $this->method->execute([
            'email' => 'test@example.com',
            'repo' => 'nonexistent/repo',
        ]);
    }

    public function testRateLimitedWhenGitHubApiThrottles(): void
    {
        $this->handler->method('handle')
            ->willThrowException(new GitHubApiException('Rate limited', 60));

        try {
            $this->method->execute([
                'email' => 'test@example.com',
                'repo' => 'owner/repo',
            ]);
            $this->fail('Expected RpcException');
        } catch (RpcException $e) {
            $this->assertEquals(RpcException::RATE_LIMITED, $e->getCode());
            $this->assertEquals(['retry_after' => 60], $e->getData());
        }
    }

    public function testAlreadyExistsWhenDuplicateSubscription(): void
    {
        $this->handler->method('handle')
            ->willThrowException(new \DomainException('Already subscribed'));

        try {
            $this->method->execute([
                'email' => 'test@example.com',
                'repo' => 'owner/repo',
            ]);
            $this->fail('Expected RpcException');
        } catch (RpcException $e) {
            $this->assertEquals(RpcException::ALREADY_EXISTS, $e->getCode());
        }
    }
}