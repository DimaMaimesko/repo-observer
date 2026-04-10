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

class SubscriptionsControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->clearDatabase();
    }

    public function testListActiveSubscriptionsFromDatabase(): void
    {
        $container = $this->getContainer();
        $repository = $container->get(SubscriptionRepository::class);

        $email = new Email('list@example.com');

        // Active subscription
        $active = Subscription::create(Id::next(), $email, Repo::fromString('owner/repo1'), 'tok1', 'unsub1');
        $active->confirm();

        $pending = Subscription::create(Id::next(), $email, Repo::fromString('owner/repo2'), 'tok2', 'unsub2');

        $disabled = Subscription::create(Id::next(), $email, Repo::fromString('owner/repo3'), 'tok3', 'unsub3');
        $disabled->confirm();
        $disabled->unsubscribe();

        $repository->save($active);
        $repository->save($pending);
        $repository->save($disabled);
        $container->get(EntityManager::class)->clear();

        $request = $this->createRequest('GET', '/api/subscriptions?email=list@example.com');
        $response = $this->getApp()->handle($request);

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertCount(1, $body);
        $this->assertEquals('owner/repo1', $body[0]['repo']);
    }

    public function testListSubscriptionsReturnsEmptyForUnknownEmail(): void
    {
        $request = $this->createRequest('GET', '/api/subscriptions?email=nobody@example.com');
        $response = $this->getApp()->handle($request);

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($body);
        $this->assertEmpty($body);
    }

    public function testListSubscriptionsWithMissingEmailReturns400(): void
    {
        $request = $this->createRequest('GET', '/api/subscriptions');
        $response = $this->getApp()->handle($request);

        $this->assertEquals(400, $response->getStatusCode());
    }

    public function testListSubscriptionsWithInvalidEmailReturns400(): void
    {
        $request = $this->createRequest('GET', '/api/subscriptions?email=not-an-email');
        $response = $this->getApp()->handle($request);

        $this->assertEquals(400, $response->getStatusCode());
    }

    public function testListSubscriptionsNormalizesEmail(): void
    {
        $container = $this->getContainer();
        $repository = $container->get(SubscriptionRepository::class);

        $sub = Subscription::create(
            Id::next(),
            new Email('case@example.com'),
            Repo::fromString('owner/repo'),
            'tok',
            'unsub'
        );
        $sub->confirm();
        $repository->save($sub);
        $container->get(EntityManager::class)->clear();

        $request = $this->createRequest('GET', '/api/subscriptions?email=CASE@EXAMPLE.COM');
        $response = $this->getApp()->handle($request);

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertCount(1, $body);
    }
}