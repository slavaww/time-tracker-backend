<?php

declare(strict_types=1);

namespace App\Dto;

final class StartTimerRequest
{
    public function __construct(
        public string $description = '',
        public ?string $clientId = null,
        public ?string $projectId = null,
        public ?string $taskId = null,
        public bool $billable = true,
        public ?string $startedAt = null,
    ) {
    }
}
