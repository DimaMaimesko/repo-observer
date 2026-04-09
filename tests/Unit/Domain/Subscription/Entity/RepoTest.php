<?php

namespace Tests\Unit\Domain\Subscription\Entity;

use App\Domain\Subscription\Entity\Repo;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class RepoTest extends TestCase
{
    public function testValidRepository(): void
    {
        $repo = Repo::fromString('owner/repository');

        $this->assertEquals('owner', $repo->getOwner());
        $this->assertEquals('repository', $repo->getName());
        $this->assertEquals('owner/repository', $repo->toString());
    }

    public function testRepositoryWithHyphensAndUnderscores(): void
    {
        $repo = Repo::fromString('my-org/my_repo-name');

        $this->assertEquals('my-org', $repo->getOwner());
        $this->assertEquals('my_repo-name', $repo->getName());
    }

    public function testRepositoryWithDots(): void
    {
        $repo = Repo::fromString('owner/repo.js');

        $this->assertEquals('owner', $repo->getOwner());
        $this->assertEquals('repo.js', $repo->getName());
    }

    public function testEmptyRepositoryThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Repo cannot be empty');

        Repo::fromString('');
    }

    public function testInvalidFormatWithoutSlashThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid repository format. Expected format: owner/repo');

        Repo::fromString('invalidformat');
    }

    public function testInvalidFormatWithSpecialCharsThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid repository format');

        Repo::fromString('owner@invalid/repo$name');
    }

    public function testTooLongRepositoryThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Repo name is too long');

        Repo::fromString('owner/' . str_repeat('a', 300));
    }

    public function testToString(): void
    {
        $repo = Repo::fromString('owner/repository');

        $this->assertEquals('owner/repository', (string) $repo);
    }
}
