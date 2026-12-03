<?php

declare(strict_types=1);

namespace App\TimeTracking;

use App\Entity\Client;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\TimeEntry;
use App\Entity\User;

final class TimeEntryNormalizer
{
    /** @return array<string, mixed> */
    public function normalize(TimeEntry $entry): array
    {
        return [
            'id' => (string) $entry->getId(),
            'description' => $entry->getDescription(),
            'startedAt' => $entry->getStartedAt()?->format(\DATE_ATOM),
            'endedAt' => $entry->getEndedAt()?->format(\DATE_ATOM),
            'billable' => $entry->isBillable(),
            'clientId' => $this->id($entry->getClient()),
            'projectId' => $this->id($entry->getProject()),
            'taskId' => $this->id($entry->getTask()),
            'updatedAt' => $entry->getUpdatedAt()->format(\DATE_ATOM),
            'deletedAt' => $entry->getDeletedAt()?->format(\DATE_ATOM),
        ];
    }

    private function id(Client|Project|Task|User|null $entity): ?string
    {
        return $entity?->getId() !== null ? (string) $entity->getId() : null;
    }
}
