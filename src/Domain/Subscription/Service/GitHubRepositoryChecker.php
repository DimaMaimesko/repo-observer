<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Service;

use App\Domain\Subscription\Entity\Repo;

interface GitHubRepositoryChecker
{
    public function ensureExists(Repo $repo): void;

    public function getLatestReleaseTag(Repo $repo): ?string;
}