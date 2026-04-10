<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Controller\Api;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use Doctrine\ORM\EntityManager;
use Tests\Integration\TestCase;

class UnsubscribeControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->clearDatabase();
    }

    public function testUnsubscribeSuccessfullyUpdatesDatabase(): void
    {
        $container = $this->getContainer();
        $repository = $container->get(SubscriptionRepository::class);

        $unsubToken = 'unsub-integration-token';
        $subscription = Subscription::create(
            Id::next(),
            new Email('unsub@example.com'),
            Repo::fromString('owner/repo'),
            'confirm-token',
            $unsubToken
        );
        $subscription->confirm();
        $repository->save($subscription);

        $id = $subscription->getId();
        $container->get(EntityManager::class)->clear();

        $request = $this->createRequest('GET', '/api/unsubscribe/' . $unsubToken);
        $response = $this->getApp()->handle($request);

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertStringContainsString('Unsubscribed successfully', $body['message']);

        $container->get(EntityManager::class)->clear();
        $updated = $repository->findById($id);
        $this->assertNotNull($updated);
        $this->assertTrue($updated->isDisabled());
        $this->assertFalse($updated->isActive());
    }

    public function testUnsubscribeWithInvalidTokenReturns404(): void
    {
        $request = $this->createRequest('GET', '/api/unsubscribe/nonexistent-token');
        $response = $this->getApp()->handle($request);

        $this->assertEquals(404, $response->getStatusCode());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertArrayHasKey('error', $body);
    }

    public function testUnsubscribePendingSubscription(): void
    {
        $container = $this->getContainer();
        $repository = $container->get(SubscriptionRepository::class);

        $unsubToken = 'pending-unsub-token';
        $subscription = Subscription::create(
            Id::next(),
            new Email('pending@example.com'),
            Repo::fromString('owner/repo'),
            'confirm-token',
            $unsubToken
        );
        $repository->save($subscription);

        $id = $subscription->getId();
        $container->get(EntityManager::class)->clear();

        $request = $this->createRequest('GET', '/api/unsubscribe/' . $unsubToken);
        $response = $this->getApp()->handle($request);

        $this->assertEquals(200, $response->getStatusCode());

        $container->get(EntityManager::class)->clear();
        $updated = $repository->findById($id);
        $this->assertTrue($updated->isDisabled());
    }
}