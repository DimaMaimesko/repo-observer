<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Controller\Api;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Id;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Entity\Subscription;
use App\Domain\Subscription\Entity\SubscriptionRepository;
use App\Domain\Subscription\Service\GitHubRepositoryChecker;
use Doctrine\ORM\EntityManager;
use Tests\Integration\TestCase;

class SubscribeControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->clearDatabase();
        $this->clearMailpit();
    }

    public function testSubscribeSuccessfullySavesToDbAndSendsEmail(): void
    {
        $app = $this->getApp();
        $container = $this->getContainer();

        // Only mock the external GitHub API — everything else is real
        $gitHubChecker = $this->createMock(GitHubRepositoryChecker::class);
        $gitHubChecker->method('ensureExists');
        $container->set(GitHubRepositoryChecker::class, $gitHubChecker);

        $request = $this->createRequest('POST', '/api/subscribe');
        $request = $request->withParsedBody([
            'email' => 'integration@example.com',
            'repo' => 'owner/repo',
        ]);

        $response = $app->handle($request);

        $this->assertEquals(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertStringContainsString('Subscription successful', $body['message']);

        $entityManager = $container->get(EntityManager::class);
        $entityManager->clear();
        $repository = $container->get(SubscriptionRepository::class);
        $subscriptions = $repository->findByEmail(new Email('integration@example.com'));
        $this->assertCount(1, $subscriptions);
        $this->assertEquals('owner/repo', $subscriptions[0]->getRepo()->toString());
        $this->assertTrue($subscriptions[0]->isPending());

        $messages = $this->getMailpitMessages();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('integration@example.com', $messages[0]['To'][0]['Address'] ?? '');
    }

    public function testSubscribeDuplicateReturns409(): void
    {
        $app = $this->getApp();
        $container = $this->getContainer();

        $gitHubChecker = $this->createMock(GitHubRepositoryChecker::class);
        $container->set(GitHubRepositoryChecker::class, $gitHubChecker);

        // Insert existing subscription into real DB
        $repository = $container->get(SubscriptionRepository::class);
        $repository->save(Subscription::create(
            Id::next(),
            new Email('duplicate@example.com'),
            Repo::fromString('owner/repo'),
            'token-1',
            'unsub-1'
        ));

        $request = $this->createRequest('POST', '/api/subscribe');
        $request = $request->withParsedBody([
            'email' => 'duplicate@example.com',
            'repo' => 'owner/repo',
        ]);

        $response = $app->handle($request);

        $this->assertEquals(409, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertStringContainsString('already exists', $body['error']);
    }

    public function testSubscribeWithMissingEmailReturns400(): void
    {
        $request = $this->createRequest('POST', '/api/subscribe');
        $request = $request->withParsedBody(['repo' => 'owner/repo']);

        $response = $this->getApp()->handle($request);

        $this->assertEquals(400, $response->getStatusCode());
    }

    public function testSubscribeWithMissingRepoReturns400(): void
    {
        $request = $this->createRequest('POST', '/api/subscribe');
        $request = $request->withParsedBody(['email' => 'test@example.com']);

        $response = $this->getApp()->handle($request);

        $this->assertEquals(400, $response->getStatusCode());
    }

    public function testSubscribeWithInvalidEmailReturns400(): void
    {
        $container = $this->getContainer();
        $gitHubChecker = $this->createMock(GitHubRepositoryChecker::class);
        $container->set(GitHubRepositoryChecker::class, $gitHubChecker);

        $request = $this->createRequest('POST', '/api/subscribe');
        $request = $request->withParsedBody([
            'email' => 'not-an-email',
            'repo' => 'owner/repo',
        ]);

        $response = $this->getApp()->handle($request);

        $this->assertEquals(400, $response->getStatusCode());
    }

    public function testSubscribeWithInvalidRepoFormatReturns400(): void
    {
        $container = $this->getContainer();
        $gitHubChecker = $this->createMock(GitHubRepositoryChecker::class);
        $container->set(GitHubRepositoryChecker::class, $gitHubChecker);

        $request = $this->createRequest('POST', '/api/subscribe');
        $request = $request->withParsedBody([
            'email' => 'test@example.com',
            'repo' => 'invalid-format',
        ]);

        $response = $this->getApp()->handle($request);

        $this->assertEquals(400, $response->getStatusCode());
    }
}