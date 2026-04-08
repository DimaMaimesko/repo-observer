<?php

declare(strict_types=1);

namespace App\Domain\Subscription\UseCase\Subscribe;

use Symfony\Component\Validator\Constraints as Assert;

class Command
{
    #[Assert\Email]
    #[Assert\NotBlank]
    public $email;

    #[Assert\NotBlank]
    public $repo;

}
