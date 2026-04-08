<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Entity;

use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity]
#[ORM\Table(name: 'subscriptions')]
class Subscription
{
    #[ORM\Id]
    #[ORM\Column(type: 'subscription_id', length: 36)]
    private Id $id;

    #[ORM\Column(type: 'subscription_email', length: 255)]
    private Email $email;

    #[ORM\Column(type: 'subscription_repository', length: 255)]
    private Repository $repo;

    #[ORM\Column(type: 'boolean')]
    private bool $confirmed;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $lastSeenTag;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    private function __construct(
        Id $id,
        Email $email,
        Repository $repo
    ) {
        $this->id = $id;
        $this->email = $email;
        $this->repo = $repo;
        $this->confirmed = false;
        $this->lastSeenTag = null;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public static function create(
        Id $id,
        Email $email,
        Repository $repo
    ): self {
        return new self($id, $email, $repo);
    }

    public function confirm(): void
    {
        if ($this->confirmed) {
            throw new InvalidArgumentException('Subscription is already confirmed');
        }

        $this->confirmed = true;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updateLastSeenTag(string $tag): void
    {
        if (empty($tag)) {
            throw new InvalidArgumentException('Tag cannot be empty');
        }

        $this->lastSeenTag = $tag;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Id
    {
        return $this->id;
    }

    public function getEmail(): Email
    {
        return $this->email;
    }

    public function getRepo(): Repository
    {
        return $this->repo;
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed;
    }

    public function getLastSeenTag(): ?string
    {
        return $this->lastSeenTag;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}