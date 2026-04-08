<?php

declare(strict_types=1);

namespace App\Model\User\Service;


use App\Domain\Subscription\Entity\Email;

class ConfirmTokenSender
{


    public function send(Email $email, string $token): void
    {

    }
}
