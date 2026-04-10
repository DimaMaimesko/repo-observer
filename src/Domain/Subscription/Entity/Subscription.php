<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Entity;

use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity]
#[ORM\Table(name: 'subscriptions')]
class Subscription
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_DISABLED = 'disabled';

    #[ORM\Id]
    #[ORM\Column(type: 'subscription_id', length: 36)]
    private Id $id;

    #[ORM\Column(type: 'subscription_email', length: 255)]
    private Email $email;

    #[ORM\Column(type: 'subscription_repository', length: 255)]
    private Repo $repo;

    #[ORM\Column(type: 'boolean')]
    private bool $confirmed;

    #[ORM\Column(name: 'confirm_token', type: 'string', length: 255, nullable: true)]
    private ?string $confirmToken = null;

    #[ORM\Column(name: 'unsubscribe_token', type: 'string', length: 255)]
    private string $unsubscribeToken;

    #[ORM\Column(type: 'string', length: 16)]
    private string $status;

    #[ORM\Column(name: 'last_seen_tag', type: 'string', length: 100, nullable: true)]
    private ?string $lastSeenTag;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    private function __construct(
        Id $id,
        Email $email,
        Repo $repo,
        string $confirmToken,
        string $unsubscribeToken
    ) {
        $this->id = $id;
        $this->email = $email;
        $this->repo = $repo;
        $this->confirmToken = $confirmToken;
        $this->unsubscribeToken = $unsubscribeToken;
        $this->status = self::STATUS_PENDING;
        $this->confirmed = false;
        $this->lastSeenTag = null;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public static function create(
        Id $id,
        Email $email,
        Repo $repo,
        ?string $confirmToken,
        string $unsubscribeToken
    ): self {
        return new self($id, $email, $repo, $confirmToken, $unsubscribeToken);
    }

    public function confirm(): void
    {
        if ($this->confirmed) {
            throw new InvalidArgumentException('Subscription is already confirmed');
        }

        $this->confirmed = true;
        $this->confirmToken = null;
        $this->status = self::STATUS_ACTIVE;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function unsubscribe(): void
    {
        if ($this->status === self::STATUS_DISABLED) {
            throw new InvalidArgumentException('Subscription is already unsubscribed');
        }

        $this->status = self::STATUS_DISABLED;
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

    public function getRepo(): Repo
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

    public function getConfirmToken(): ?string
    {
        return $this->confirmToken;
    }

    public function getUnsubscribeToken(): string
    {
        return $this->unsubscribeToken;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isDisabled(): bool
    {
        return $this->status === self::STATUS_DISABLED;
    }
}