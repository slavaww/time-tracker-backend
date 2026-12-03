<?php

declare(strict_types=1);

namespace App\Doctrine;

use App\Entity\TimeEntry;
use App\Repository\TimeEntryRepository;

final class RunningTimerGuard
{
    public bool $suspended = false;

    public function __construct(private readonly TimeEntryRepository $entries)
    {
    }

    public function assertSingle(TimeEntry $entry): void
    {
        if ($this->suspended || !$entry->isRunning() || $entry->getUser() === null) {
            return;
        }

        $other = $this->entries->findRunning($entry->getUser());
        if ($other === null) {
            return;
        }
        if ($entry->getId() !== null && $other->getId()?->equals($entry->getId()) === true) {
            return;
        }

        throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException('A timer is already running.');
    }
}
