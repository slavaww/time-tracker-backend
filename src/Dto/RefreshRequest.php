<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class RefreshRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $refresh_token = '',
    ) {
    }
}
