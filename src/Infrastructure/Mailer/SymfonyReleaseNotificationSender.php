<?php

declare(strict_types=1);

namespace App\Infrastructure\Mailer;

use App\Domain\Subscription\Entity\Email;
use App\Domain\Subscription\Entity\Repo;
use App\Domain\Subscription\Service\ReleaseNotificationSender;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email as MimeEmail;

class SymfonyReleaseNotificationSender implements ReleaseNotificationSender
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly string $fromEmail,
        private readonly string $baseUrl,
    ) {
    }

    public function send(Email $email, Repo $repo, string $tag, string $unsubscribeToken): void
    {
        $repoUrl = sprintf('https://github.com/%s/releases/tag/%s', $repo->toString(), $tag);
        $unsubscribeUrl = sprintf('%s/api/unsubscribe/%s', rtrim($this->baseUrl, '/'), $unsubscribeToken);

        $message = (new MimeEmail())
            ->from($this->fromEmail)
            ->to($email->getValue())
            ->subject(sprintf('New Release: %s %s', $repo->toString(), $tag))
            ->text(sprintf(
                "A new release has been published for %s!\n\nVersion: %s\nRelease URL: %s\n\nTo unsubscribe: %s",
                $repo->toString(),
                $tag,
                $repoUrl,
                $unsubscribeUrl
            ))
            ->html(sprintf(
                '<h1>New Release: %s</h1>'
                . '<p>Version: <strong>%s</strong></p>'
                . '<p><a href="%s">View Release on GitHub</a></p>'
                . '<hr>'
                . '<p><small><a href="%s">Unsubscribe</a></small></p>',
                htmlspecialchars($repo->toString(), ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($tag, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($repoUrl, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($unsubscribeUrl, ENT_QUOTES, 'UTF-8')
            ));

        $this->mailer->send($message);
    }
}