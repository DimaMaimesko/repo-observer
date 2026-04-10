<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Repository;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use App\Infrastructure\Repository\DoctrineSubscriptionRepository;
use Doctrine\ORM\EntityManager;
use Tests\TestCase;

class DoctrineSubscriptionRepositoryTest extends \Tests\Integration\TestCase
{
    private DoctrineSubscriptionRepository $repository;
    private EntityManager $entityManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entityManager = $this->getContainer()->get(EntityManager::class);
        $this->repository = new DoctrineSubscriptionRepository($this->entityManager);

        // Clean database before each test
        $this->clearDatabase();
    }

    public function testSaveAndFindById(): void
    {
        $id = Id::next();
        $subscription = Subscription::create(
            $id,
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'token-123',
            'token-123'
        );

        $this->repository->save($subscription);

        $this->entityManager->clear();

        $found = $this->repository->findById($id);

        $this->assertNotNull($found);
        $this->assertEquals($id->getValue(), $found->getId()->getValue());
        $this->assertEquals('test@example.com', $found->getEmail()->getValue());
        $this->assertEquals('owner/repo', $found->getRepo()->toString());
    }

    public function testFindByEmail(): void
    {
        $email = new Email('test@example.com');

        $sub1 = Subscription::create(
            Id::next(),
            $email,
            Repo::fromString('owner/repo1'),
            'token1',
            'token1'
        );

        $sub2 = Subscription::create(
            Id::next(),
            $email,
            Repo::fromString('owner/repo2'),
            'token2',
            'token2'
        );

        $this->repository->save($sub1);
        $this->repository->save($sub2);

        $this->entityManager->clear();

        $subscriptions = $this->repository->findByEmail($email);

        $this->assertCount(2, $subscriptions);
    }

    public function testHasByEmailAndRepo(): void
    {
        $email = new Email('test@example.com');
        $repo = Repo::fromString('owner/repo');

        $subscription = Subscription::create(
            Id::next(),
            $email,
            $repo,
            'token',
            'token'
        );

        $this->repository->save($subscription);
        $this->entityManager->clear();

        $this->assertTrue($this->repository->hasByEmailAndRepo($email, $repo));
        $this->assertFalse($this->repository->hasByEmailAndRepo(
            new Email('other@example.com'),
            $repo
        ));
    }

    public function testDelete(): void
    {
        $id = Id::next();
        $subscription = Subscription::create(
            $id,
            new Email('test@example.com'),
            Repo::fromString('owner/repo'),
            'token',
            'token'
        );

        $this->repository->save($subscription);
        $this->entityManager->clear();

        $found = $this->repository->findById($id);
        $this->repository->delete($found);
        $this->entityManager->clear();

        $this->assertNull($this->repository->findById($id));
    }


}