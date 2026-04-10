<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Mailer;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Service\ReleaseNotificationSender;
use Tests\Integration\TestCase;

class SymfonyReleaseNotificationSenderTest extends TestCase
{
    private ReleaseNotificationSender $sender;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMailpit();
        $this->sender = $this->getContainer()->get(ReleaseNotificationSender::class);
    }

    public function testSendDeliversEmailViaSmtp(): void
    {
        $this->sender->send(
            new Email('user@example.com'),
            Repo::fromString('laravel/framework'),
            'v11.0.0',
            'unsub-token-abc'
        );

        $messages = $this->getMailpitMessages();

        $this->assertCount(1, $messages);
        $this->assertEquals('user@example.com', $messages[0]['To'][0]['Address']);
        $this->assertStringContainsString('laravel/framework', $messages[0]['Subject']);
        $this->assertStringContainsString('v11.0.0', $messages[0]['Subject']);
    }

    public function testSendEmailContainsReleaseUrl(): void
    {
        $this->sender->send(
            new Email('reader@example.com'),
            Repo::fromString('owner/repo'),
            'v2.0.0',
            'unsub-token'
        );

        $messages = $this->getMailpitMessages();
        $this->assertCount(1, $messages);

        $message = $this->getMailpitMessage($messages[0]['ID']);
        $textBody = $message['Text'] ?? '';

        $this->assertStringContainsString(
            'https://github.com/owner/repo/releases/tag/v2.0.0',
            $textBody
        );
    }

    public function testSendEmailContainsUnsubscribeUrl(): void
    {
        $this->sender->send(
            new Email('reader@example.com'),
            Repo::fromString('owner/repo'),
            'v1.0.0',
            'my-unsub-token'
        );

        $messages = $this->getMailpitMessages();
        $message = $this->getMailpitMessage($messages[0]['ID']);
        $textBody = $message['Text'] ?? '';

        $this->assertStringContainsString('/api/unsubscribe/my-unsub-token', $textBody);
    }
}