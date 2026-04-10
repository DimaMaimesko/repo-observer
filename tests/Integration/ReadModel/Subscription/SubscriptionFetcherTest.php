<?php

declare(strict_types=1);

namespace Tests\Integration\ReadModel\Subscription;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use App\Infrastructure\Repository\DoctrineSubscriptionRepository;
use App\ReadModel\Subscription\SubscriptionFetcher;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManager;
use Tests\Integration\TestCase;

class SubscriptionFetcherTest extends TestCase
{
    private SubscriptionFetcher $fetcher;
    private DoctrineSubscriptionRepository $repository;
    private EntityManager $entityManager;
    private Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entityManager = $this->getContainer()->get(EntityManager::class);
        $this->connection = $this->getContainer()->get(Connection::class);
        $this->repository = new DoctrineSubscriptionRepository($this->entityManager);
        $this->fetcher = new SubscriptionFetcher($this->connection, $this->entityManager);

        $this->clearDatabase();
    }

    public function testGetActiveByEmailReturnsOnlyActiveSubscriptions(): void
    {
        $email = new Email('test@example.com');

        $activeSub = Subscription::create(
            Id::next(),
            $email,
            Repo::fromString('owner/repo1'),
            'token1',
            'unsubscribe1'
        );
        $activeSub->confirm();

        $pendingSub = Subscription::create(
            Id::next(),
            $email,
            Repo::fromString('owner/repo2'),
            'token2',
            'unsubscribe2'
        );

        $disabledSub = Subscription::create(
            Id::next(),
            $email,
            Repo::fromString('owner/repo3'),
            'token3',
            'unsubscribe3'
        );
        $disabledSub->confirm();
        $disabledSub->unsubscribe();

        $this->repository->save($activeSub);
        $this->repository->save($pendingSub);
        $this->repository->save($disabledSub);

        $this->entityManager->clear();

        $result = $this->fetcher->getActiveByEmail('test@example.com');

        $this->assertCount(1, $result);
        $this->assertEquals('owner/repo1', $result[0]->repo);
    }

    public function testGetActiveByEmailReturnsEmptyArrayWhenNoActiveSubscriptions(): void
    {
        $result = $this->fetcher->getActiveByEmail('nonexistent@example.com');

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }
}