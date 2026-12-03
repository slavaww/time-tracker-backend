<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateUserRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Email]
        public string $email = '',
        #[Assert\Length(max: 80)]
        public ?string $nickname = null,
        #[Assert\NotBlank]
        public string $timezone = 'UTC',
        #[Assert\Choice(choices: ['basic', 'standard', 'full'])]
        public string $accessLevel = 'full',
        public ?string $password = null,
        public bool $superadmin = false,
    ) {
    }
}
