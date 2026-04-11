<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Service;

use App\Domain\Subscription\Entity\Email;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email as MimeEmail;

class ConfirmTokenSender
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly string $fromEmail,
        private readonly string $baseUrl
    ) {
    }

    public function send(Email $email, string $token): void
    {
        $confirmUrl = sprintf('%s/api/confirm/%s', rtrim($this->baseUrl, '/'), $token);

        $message = (new MimeEmail())
            ->from($this->fromEmail)
            ->to($email->getValue())
            ->subject('Confirm Your Subscription')
            ->text(sprintf(
                "Please confirm your subscription by clicking the link below:\n\n%s\n\nOr use this token: %s",
                $confirmUrl,
                $token
            ))
            ->html(sprintf(
                '<h1>Email Confirmation</h1>'
                . '<p>Please confirm your subscription by clicking the button below:</p>'
                . '<p><a href="%s" style="display:inline-block;padding:12px 24px;background:#667eea;color:white;text-decoration:none;border-radius:6px;font-weight:bold;">Confirm Subscription</a></p>'
                . '<p style="color:#888;font-size:13px;">Or copy this link: <a href="%s">%s</a></p>',
                htmlspecialchars($confirmUrl, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($confirmUrl, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($confirmUrl, ENT_QUOTES, 'UTF-8')
            ));

        $this->mailer->send($message);
    }
}