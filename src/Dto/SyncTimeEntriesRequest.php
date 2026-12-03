<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class SyncTimeEntriesRequest
{
    /**
     * @param list<array<string, mixed>> $entries
     */
    public function __construct(
        #[Assert\Count(min: 1)]
        public array $entries = [],
    ) {
    }
}
