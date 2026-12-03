<?php

declare(strict_types=1);

namespace App\TimeTracking;

use App\Entity\TimeEntry;

final class TimerAlreadyRunning extends \RuntimeException
{
    public function __construct(public readonly TimeEntry $entry)
    {
        parent::__construct('A timer is already running.');
    }
}
