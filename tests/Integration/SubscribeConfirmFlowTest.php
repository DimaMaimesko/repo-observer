<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\Service\GitHubRepositoryChecker;
use Doctrine\ORM\EntityManager;

class SubscribeConfirmFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->clearDatabase();
        $this->clearMailpit();
    }

    public function testFullSubscribeConfirmListFlow(): void
    {
        $container = $this->getContainer();
        $app = $this->getApp();

        // Mock only the external GitHub API
        $gitHubChecker = $this->createMock(GitHubRepositoryChecker::class);
        $gitHubChecker->method('ensureExists');
        $container->set(GitHubRepositoryChecker::class, $gitHubChecker);

        // Step 1: Subscribe
        $request = $this->createRequest('POST', '/api/subscribe');
        $request = $request->withParsedBody([
            'email' => 'flow@example.com',
            'repo' => 'symfony/symfony',
        ]);
        $response = $app->handle($request);
        $this->assertEquals(200, $response->getStatusCode());

        // Step 2: Verify confirmation email was sent
        $messages = $this->getMailpitMessages();
        $this->assertCount(1, $messages);

        // Step 3: Extract confirm token from database
        $container->get(EntityManager::class)->clear();
        $repository = $container->get(SubscriptionRepository::class);
        $subscriptions = $repository->findByEmail(new Email('flow@example.com'));
        $this->assertCount(1, $subscriptions);
        $confirmToken = $subscriptions[0]->getConfirmToken();
        $this->assertNotNull($confirmToken);
        $this->assertTrue($subscriptions[0]->isPending());

        // Step 4: Confirm the subscription
        $request = $this->createRequest('GET', '/api/confirm/' . $confirmToken);
        $response = $app->handle($request);
        $this->assertEquals(200, $response->getStatusCode());

        // Step 5: Verify it's now active in the database
        $container->get(EntityManager::class)->clear();
        $subscriptions = $repository->findByEmail(new Email('flow@example.com'));
        $this->assertTrue($subscriptions[0]->isActive());

        // Step 6: List subscriptions — should return the active one
        $request = $this->createRequest('GET', '/api/subscriptions?email=flow@example.com');
        $response = $app->handle($request);
        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertCount(1, $body);
        $this->assertEquals('symfony/symfony', $body[0]['repo']);
    }

    public function testFullSubscribeConfirmUnsubscribeFlow(): void
    {
        $container = $this->getContainer();
        $app = $this->getApp();

        $gitHubChecker = $this->createMock(GitHubRepositoryChecker::class);
        $gitHubChecker->method('ensureExists');
        $container->set(GitHubRepositoryChecker::class, $gitHubChecker);

        // Subscribe
        $request = $this->createRequest('POST', '/api/subscribe');
        $request = $request->withParsedBody([
            'email' => 'lifecycle@example.com',
            'repo' => 'owner/repo',
        ]);
        $app->handle($request);

        // Get tokens from DB
        $container->get(EntityManager::class)->clear();
        $repository = $container->get(SubscriptionRepository::class);
        $sub = $repository->findByEmail(new Email('lifecycle@example.com'))[0];
        $confirmToken = $sub->getConfirmToken();
        $unsubToken = $sub->getUnsubscribeToken();

        // Confirm
        $request = $this->createRequest('GET', '/api/confirm/' . $confirmToken);
        $response = $app->handle($request);
        $this->assertEquals(200, $response->getStatusCode());

        // Unsubscribe
        $request = $this->createRequest('GET', '/api/unsubscribe/' . $unsubToken);
        $response = $app->handle($request);
        $this->assertEquals(200, $response->getStatusCode());

        // Verify disabled in DB
        $container->get(EntityManager::class)->clear();
        $sub = $repository->findByEmail(new Email('lifecycle@example.com'))[0];
        $this->assertTrue($sub->isDisabled());

        // Verify no longer listed as active
        $request = $this->createRequest('GET', '/api/subscriptions?email=lifecycle@example.com');
        $response = $app->handle($request);
        $body = json_decode((string) $response->getBody(), true);
        $this->assertEmpty($body);
    }
}