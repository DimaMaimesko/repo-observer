<?php

declare(strict_types=1);

namespace App\ReadModel\Subscription;


class SimpleView
{
    public function __construct(
        public readonly string $email,
        public readonly string $repo,
        public readonly bool $confirmed,
        public readonly ?string $last_seen_tag = null,
    ) {
    }

    public static function fromDatabase(array $data): self
    {
        return new self(
            email: $data['email'],
            repo: $data['repo'],
            confirmed: (bool) $data['confirmed'],
            last_seen_tag: $data['last_seen_tag'] ?? null,
        );
    }
}
