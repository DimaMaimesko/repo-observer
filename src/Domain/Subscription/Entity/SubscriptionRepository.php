<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Entity;

interface SubscriptionRepository
{
    public function save(Subscription $subscription): void;

    public function findById(Id $id): ?Subscription;

    public function findByEmail(Email $email): array;

    public function findByRepo(Repository $repo): array;


    public function delete(Subscription $subscription): void;

    public function hasByEmailAndRepo(Email $email, Repository $repo);
}