<?php

declare(strict_types=1);

namespace App\Domain\Subscription\UseCase\Unsubscribe;

class Command
{
    #[Assert\NotBlank]
    public $token;

    public function __construct(string $token)
    {
        $this->token = $token;
    }
}
