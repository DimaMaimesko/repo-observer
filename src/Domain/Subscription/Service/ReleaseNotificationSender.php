<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Service;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Repo;

interface ReleaseNotificationSender
{
    public function send(Email $email, Repo $repo, string $tag, string $unsubscribeToken): void;
}