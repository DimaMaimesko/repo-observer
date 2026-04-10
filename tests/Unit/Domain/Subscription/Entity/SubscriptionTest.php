<?php

namespace Tests\Unit\Domain\Subscription\Entity;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SubscriptionTest extends TestCase
{
    public function testCreateSubscription(): void
    {
        $id = Id::next();
        $email = new Email('test@example.com');
        $repo = Repo::fromString('owner/repo');
        $token = 'test-token-123';

        $subscription = Subscription::create($id, $email, $repo, $token, $token);

        $this->assertSame($id, $subscription->getId());
        $this->assertSame($email, $subscription->getEmail());
        $this->assertSame($repo, $subscription->getRepo());
        $this->assertEquals($token, $subscription->getConfirmToken());
        $this->assertFalse($subscription->isConfirmed());
        $this->assertTrue($subscription->isPending());
        $this->assertFalse($subscription->isActive());
        $this->assertNull($subscription->getLastSeenTag());
    }

    public function testConfirmSubscription(): void
    {
        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'token',
            'token'
        );

        $this->assertFalse($subscription->isConfirmed());

        $subscription->confirm();

        $this->assertTrue($subscription->isConfirmed());
    }

    public function testAlreadyConfirmed(): void
    {
        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'token',
            'token'
        );

        $subscription->confirm();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Subscription is already confirmed');

        $subscription->confirm();
    }

    public function testUpdateLastSeenTag(): void
    {
        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'token',
            'token'
        );

        $this->assertNull($subscription->getLastSeenTag());

        $subscription->updateLastSeenTag('v1.0.0');

        $this->assertEquals('v1.0.0', $subscription->getLastSeenTag());
    }

    public function testUpdateLastSeenTagWithEmptyValueThrowsException(): void
    {
        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'token',
            'token'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag cannot be empty');

        $subscription->updateLastSeenTag('');
    }

    public function testCreatedAtIsSet(): void
    {
        $before = new \DateTimeImmutable();

        $subscription = Subscription::create(
            Id::next(),
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'token',
            'token'
        );

        $after = new \DateTimeImmutable();

        $this->assertGreaterThanOrEqual($before, $subscription->getCreatedAt());
        $this->assertLessThanOrEqual($after, $subscription->getCreatedAt());
    }

}
