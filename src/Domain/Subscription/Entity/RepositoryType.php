<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Entity;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\StringType;

class RepositoryType extends StringType
{
    public const NAME = 'subscription_repository';

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof Repository) {
            return $value->getValue();
        }

        return $value;
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?Repository
    {
        if ($value === null || $value instanceof Repository) {
            return $value;
        }

        return Repository::fromString($value);
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}