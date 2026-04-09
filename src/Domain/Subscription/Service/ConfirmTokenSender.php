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
        private readonly string $fromEmail
    ) {
    }

    public function send(Email $email, string $token): void
    {
        $message = (new MimeEmail())
            ->from($this->fromEmail)
            ->to($email->getValue())
            ->subject('Confirm Your Email')
            ->text('Your confirmation token: ' . $token)
            ->html(sprintf(
                '<h1>Email Confirmation</h1><p>Your confirmation token: <strong>%s</strong></p>',
                htmlspecialchars($token, ENT_QUOTES, 'UTF-8')
            ));

        $this->mailer->send($message);
    }
}