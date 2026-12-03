<?php

declare(strict_types=1);

namespace App\Dto;

final class StopTimerRequest
{
    public function __construct(
        public ?string $endedAt = null,
    ) {
    }
}
