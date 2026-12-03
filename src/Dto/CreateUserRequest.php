<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateUserRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Email]
        public string $email = '',
        #[Assert\Length(max: 80)]
        public ?string $nickname = null,
        #[Assert\NotBlank]
        #[Assert\Length(min: 8)]
        public string $password = '',
        public string $timezone = 'UTC',
    ) {
    }
}
