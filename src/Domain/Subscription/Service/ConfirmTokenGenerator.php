<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Service;


use Ramsey\Uuid\Uuid;

class ConfirmTokenGenerator
{
    public function generate(): string
    {
        return Uuid::uuid4()->toString();
    }
}
