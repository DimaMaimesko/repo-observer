<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Service;

class RepositoryNotFoundException extends \DomainException
{
    public function __construct(string $repo)
    {
        parent::__construct(sprintf('Repository "%s" not found on GitHub.', $repo));
    }
}