<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Entity;

interface SubscriptionRepository
{
    public function save(Subscription $subscription): void;

    public function findById(Id $id): ?Subscription;

    public function findByEmail(Email $email): array;

    public function delete(Subscription $subscription): void;

    public function hasByEmailAndRepo(Email $email, Repo $repo);

    public function findByConfirmToken(string $confirmToken): ?Subscription;

    public function findByUnsubscribeToken(string $unsubscribeToken): ?Subscription;

    public function findAllActive(): array;

    public function findDistinctActiveRepos(): array;

    public function findActiveByRepo(Repo $repo): array;
}