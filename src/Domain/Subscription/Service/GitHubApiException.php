<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Service;

class GitHubApiException extends \RuntimeException
{
    private int $retryAfterSeconds;

    public function __construct(string $message, int $retryAfterSeconds = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->retryAfterSeconds = $retryAfterSeconds;
    }

    public function getRetryAfterSeconds(): int
    {
        return $this->retryAfterSeconds;
    }

    public static function rateLimited(int $retryAfterSeconds): self
    {
        return new self(
            sprintf('GitHub API rate limit exceeded. Retry after %d seconds.', $retryAfterSeconds),
            $retryAfterSeconds
        );
    }
}