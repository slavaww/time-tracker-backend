<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ReportQuery
{
    public function __construct(
        #[Assert\Date]
        public ?string $from = null,
        #[Assert\Date]
        public ?string $to = null,
        #[Assert\Choice(choices: ['day', 'week', 'month'])]
        public ?string $period = null,
        #[Assert\Date]
        public ?string $date = null,
        #[Assert\Choice(choices: ['client', 'project', 'task'])]
        public string $groupBy = 'client',
        public ?string $clientId = null,
    ) {
    }
}
