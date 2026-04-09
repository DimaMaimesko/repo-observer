<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Entity;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;
use Webmozart\Assert\Assert;

class Id
{
    private string $value;

    private function __construct(string $value)
    {
        Assert::notEmpty($value);

        Assert::uuid($value);

        $this->value = $value;
    }

    public static function next(): self
    {
        return new self(Uuid::uuid4()->toString());
    }


    public function getValue(): string
    {
        return $this->value;
    }

    public function toString(): string
    {
        return $this->value;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }


    public function __toString(): string
    {
        return $this->value;
    }
}