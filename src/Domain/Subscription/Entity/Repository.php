<?php

namespace App\Domain\Subscription\Entity;

use InvalidArgumentException;

class Repository
{
    private string $owner;
    private string $name;

    private function __construct(string $value)
    {
        if (empty($value)) {
            throw new InvalidArgumentException('Repository cannot be empty');
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+\/[a-zA-Z0-9_.-]+$/', $value)) {
            throw new InvalidArgumentException(
                'Invalid repository format. Expected format: owner/repo'
            );
        }

        if (strlen($value) > 255) {
            throw new InvalidArgumentException('Repository name is too long');
        }
        [$this->owner, $this->name] = explode('/', $value, 2);
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function toString(): string
    {
        return "{$this->owner}/{$this->name}";
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function equals(Repository $other): bool
    {
        return $this->toString() === $other->toString();
    }


    public function __toString(): string
    {
        return $this->toString();
    }
}