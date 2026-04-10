<?php

namespace App\ReadModel\Subscription;

use App\Domain\Subscription\Entity\Subscription;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

class SubscriptionFetcher
{
    private EntityRepository $repository;

    public function __construct(
        protected Connection $connection,
        protected EntityManagerInterface $entityManager
    )
    {
        $this->repository = $entityManager->getRepository(Subscription::class);
    }

    public function getActiveByEmail(string $email): array
    {
        $qb = $this->connection->createQueryBuilder();

        $result = $qb
            ->select(
                'email',
                'repo',
                'confirmed',
                'last_seen_tag',
                'created_at',
            )
            ->from('subscriptions')
            ->where('email = :email')
            ->andWhere('status = :status')
            ->setParameter('email', $email)
            ->setParameter('status', Subscription::STATUS_ACTIVE)
            ->orderBy('created_at', 'DESC')
            ->executeQuery()
            ->fetchAllAssociative();

        return array_map(
            fn(array $row) => SimpleView::fromDatabase($row),
            $result
        );
    }


}