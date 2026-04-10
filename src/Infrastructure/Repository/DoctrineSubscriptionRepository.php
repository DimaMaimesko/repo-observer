<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\OptimisticLockException;

class DoctrineSubscriptionRepository implements SubscriptionRepository
{
    public function __construct(
        private EntityManager $entityManager
    ) {
    }

    /**
     * @throws OptimisticLockException
     * @throws ORMException
     */
    public function save(Subscription $subscription): void
    {
        $this->entityManager->persist($subscription);
        $this->entityManager->flush();
    }

    public function findById(Id $id): ?Subscription
    {
        return $this->entityManager->find(Subscription::class, $id);
    }

    public function findByEmail(Email $email): array
    {
        return $this->entityManager->getRepository(Subscription::class)
            ->findBy(['email' => $email]);
    }


    public function delete(Subscription $subscription): void
    {
        $this->entityManager->remove($subscription);
        $this->entityManager->flush();
    }

    public function hasByEmailAndRepo(Email $email, Repo $repo): bool
    {
        $result = $this->entityManager->getRepository(Subscription::class)
            ->findBy([
                'email' => $email,
                'repo' => $repo
            ]);

        return count($result) > 0;
    }

    public function findByConfirmToken(string $confirmToken): ?Subscription
    {
        return $this->entityManager->getRepository(Subscription::class)
            ->findOneBy(['confirmToken' => $confirmToken]);
    }

    public function findByUnsubscribeToken(string $unsubscribeToken): ?Subscription
    {
        return $this->entityManager->getRepository(Subscription::class)
            ->findOneBy(['unsubscribeToken' => $unsubscribeToken]);
    }

    public function findAllActive(): array
    {
        return $this->entityManager->getRepository(Subscription::class)
            ->findBy(['status' => Subscription::STATUS_ACTIVE]);
    }

    public function findDistinctActiveRepos(): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('DISTINCT s.repo')
            ->from(Subscription::class, 's')
            ->where('s.status = :status')
            ->setParameter('status', Subscription::STATUS_ACTIVE);

        $results = $qb->getQuery()->getResult();

        return array_map(
            fn(array $row) => $row['repo'],
            $results
        );
    }

    public function findActiveByRepo(Repo $repo): array
    {
        return $this->entityManager->getRepository(Subscription::class)
            ->findBy([
                'repo' => $repo,
                'status' => Subscription::STATUS_ACTIVE,
            ]);
    }
}