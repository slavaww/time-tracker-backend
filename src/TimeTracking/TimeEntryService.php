<?php

declare(strict_types=1);

namespace App\TimeTracking;

use App\Doctrine\RunningTimerGuard;
use App\Dto\StartTimerRequest;
use App\Entity\Client;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\TimeEntry;
use App\Entity\User;
use App\Repository\ClientRepository;
use App\Repository\ProjectRepository;
use App\Repository\TaskRepository;
use App\Repository\TimeEntryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Uid\Uuid;

final class TimeEntryService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TimeEntryRepository $entries,
        private readonly ClientRepository $clients,
        private readonly ProjectRepository $projects,
        private readonly TaskRepository $tasks,
        private readonly RunningTimerGuard $runningTimers,
        private readonly TimeEntryNormalizer $normalizer,
        private readonly ClockInterface $clock,
    ) {
    }

    public function start(User $user, StartTimerRequest $request): TimeEntry
    {
        $existing = $this->entries->findRunning($user);
        if ($existing !== null) {
            throw new TimerAlreadyRunning($existing);
        }

        $entry = new TimeEntry();
        $entry->assignUser($user);
        $entry->setDescription($request->description);
        $entry->setBillable($request->billable);
        $entry->setStartedAt($this->parseDate($request->startedAt) ?? $this->clock->now());
        $entry->setClient($this->requireClient($user, $request->clientId));
        $entry->setProject($this->requireProject($user, $request->projectId));
        $entry->setTask($this->requireTask($user, $request->taskId));
        $this->entityManager->persist($entry);
        $this->entityManager->flush();

        return $entry;
    }

    public function stop(User $user, ?string $endedAt): TimeEntry
    {
        $running = $this->entries->findRunning($user);
        if ($running === null) {
            throw new NotFoundHttpException('No running timer.');
        }

        $running->close($this->parseDate($endedAt) ?? $this->clock->now());
        $this->entityManager->flush();

        return $running;
    }

    public function current(User $user): ?TimeEntry
    {
        return $this->entries->findRunning($user);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{conflict: bool, results: list<array<string, mixed>>}
     */
    public function sync(User $user, array $rows): array
    {
        $parsed = [];
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                throw new UnprocessableEntityHttpException(sprintf('Entry %d is invalid.', $index));
            }
            $parsed[] = $this->parseRow($user, $row, $index);
        }

        $results = [];
        $conflict = false;
        $this->runningTimers->suspended = true;
        try {
            foreach ($parsed as $row) {
                $result = $this->syncOne($user, $row);
                if ($result['status'] === 'conflict') {
                    $conflict = true;
                }
                $results[] = $result;
                $this->entityManager->flush();
            }
        } finally {
            $this->runningTimers->suspended = false;
        }

        return ['conflict' => $conflict, 'results' => $results];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function syncOne(User $user, array $row): array
    {
        $id = $row['id'];
        $existing = $this->entries->findOwned($user, $id);

        if ($existing === null && $row['deletedAt'] !== null) {
            return ['id' => (string) $id, 'status' => 'deleted', 'entry' => null];
        }

        if ($existing !== null && $row['updatedAt'] <= $existing->getUpdatedAt()) {
            if ($this->sameState($existing, $row)) {
                return ['id' => (string) $id, 'status' => 'unchanged', 'entry' => $this->normalizer->normalize($existing)];
            }

            return ['id' => (string) $id, 'status' => 'conflict', 'entry' => $this->normalizer->normalize($existing)];
        }

        if ($row['endedAt'] === null && $row['deletedAt'] === null) {
            $running = $this->entries->findRunning($user);
            if ($running !== null && $running->getId()?->equals($id) !== true) {
                if ($row['updatedAt'] > $running->getUpdatedAt()) {
                    $closeAt = $row['startedAt'] > $running->getStartedAt() ? $row['startedAt'] : $this->clock->now();
                    $running->close($closeAt);
                    $running->setPreserveUpdatedAt(false);
                } else {
                    return ['id' => (string) $id, 'status' => 'conflict', 'entry' => $this->normalizer->normalize($running)];
                }
            }
        }

        $entry = $existing ?? new TimeEntry();
        if ($existing === null) {
            $entry->assignId($id);
            $entry->assignUser($user);
        }

        $entry->setPreserveUpdatedAt(true);
        $entry->setDescription($row['description']);
        $entry->setBillable($row['billable']);
        $entry->setStartedAt($row['startedAt']);
        $entry->setEndedAt($row['endedAt']);
        $entry->setClient($row['client']);
        $entry->setProject($row['project']);
        $entry->setTask($row['task']);
        $entry->markUpdated($row['updatedAt']);
        if ($row['deletedAt'] !== null) {
            $entry->markDeleted($row['deletedAt']);
        }
        $entry->normalizeHierarchy();
        if ($existing === null) {
            $this->entityManager->persist($entry);
        }

        return [
            'id' => (string) $id,
            'status' => $existing === null ? 'created' : ($row['deletedAt'] !== null ? 'deleted' : 'updated'),
            'entry' => $this->normalizer->normalize($entry),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{
     *     id: Uuid,
     *     description: string,
     *     startedAt: \DateTimeImmutable,
     *     endedAt: ?\DateTimeImmutable,
     *     billable: bool,
     *     updatedAt: \DateTimeImmutable,
     *     deletedAt: ?\DateTimeImmutable,
     *     client: ?Client,
     *     project: ?Project,
     *     task: ?Task
     * }
     */
    private function parseRow(User $user, array $row, int $index): array
    {
        try {
            $id = Uuid::fromString((string) ($row['id'] ?? ''));
        } catch (\InvalidArgumentException) {
            throw new UnprocessableEntityHttpException(sprintf('Entry %d has an invalid id.', $index));
        }

        $startedAt = $this->parseDate(isset($row['startedAt']) ? (string) $row['startedAt'] : null);
        $updatedAt = $this->parseDate(isset($row['updatedAt']) ? (string) $row['updatedAt'] : null);
        if ($startedAt === null || $updatedAt === null) {
            throw new UnprocessableEntityHttpException(sprintf('Entry %d requires startedAt and updatedAt.', $index));
        }

        return [
            'id' => $id,
            'description' => (string) ($row['description'] ?? ''),
            'startedAt' => $startedAt,
            'endedAt' => $this->parseDate(isset($row['endedAt']) ? (string) $row['endedAt'] : null),
            'billable' => (bool) ($row['billable'] ?? true),
            'updatedAt' => $updatedAt,
            'deletedAt' => $this->parseDate(isset($row['deletedAt']) ? (string) $row['deletedAt'] : null),
            'client' => $this->requireClient($user, isset($row['clientId']) ? (string) $row['clientId'] : null),
            'project' => $this->requireProject($user, isset($row['projectId']) ? (string) $row['projectId'] : null),
            'task' => $this->requireTask($user, isset($row['taskId']) ? (string) $row['taskId'] : null),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function sameState(TimeEntry $entry, array $row): bool
    {
        return $entry->getDescription() === $row['description']
            && $entry->isBillable() === $row['billable']
            && $this->sameInstant($entry->getStartedAt(), $row['startedAt'])
            && $this->sameInstant($entry->getEndedAt(), $row['endedAt'])
            && $this->sameInstant($entry->getDeletedAt(), $row['deletedAt'])
            && $this->sameId($entry->getClient()?->getId(), $row['client']?->getId())
            && $this->sameId($entry->getProject()?->getId(), $row['project']?->getId())
            && $this->sameId($entry->getTask()?->getId(), $row['task']?->getId());
    }

    private function sameInstant(?\DateTimeImmutable $left, ?\DateTimeImmutable $right): bool
    {
        if ($left === null || $right === null) {
            return $left === null && $right === null;
        }

        return $left->getTimestamp() === $right->getTimestamp();
    }

    private function sameId(?Uuid $left, ?Uuid $right): bool
    {
        if ($left === null || $right === null) {
            return $left === null && $right === null;
        }

        return $left->equals($right);
    }

    private function requireClient(mixed $user, ?string $id): ?Client
    {
        if ($id === null || $id === '') {
            return null;
        }
        if (!$user instanceof User) {
            throw new UnprocessableEntityHttpException('Client not found.');
        }

        try {
            $client = $this->clients->findOwned($user, Uuid::fromString($id));
        } catch (\InvalidArgumentException) {
            throw new UnprocessableEntityHttpException('Client not found.');
        }
        if ($client === null) {
            throw new UnprocessableEntityHttpException('Client not found.');
        }

        return $client;
    }

    private function requireProject(mixed $user, ?string $id): ?Project
    {
        if ($id === null || $id === '') {
            return null;
        }
        if (!$user instanceof User) {
            throw new UnprocessableEntityHttpException('Project not found.');
        }

        try {
            $project = $this->projects->findOwned($user, Uuid::fromString($id));
        } catch (\InvalidArgumentException) {
            throw new UnprocessableEntityHttpException('Project not found.');
        }
        if ($project === null) {
            throw new UnprocessableEntityHttpException('Project not found.');
        }

        return $project;
    }

    private function requireTask(mixed $user, ?string $id): ?Task
    {
        if ($id === null || $id === '') {
            return null;
        }
        if (!$user instanceof User) {
            throw new UnprocessableEntityHttpException('Task not found.');
        }

        try {
            $task = $this->tasks->findOwned($user, Uuid::fromString($id));
        } catch (\InvalidArgumentException) {
            throw new UnprocessableEntityHttpException('Task not found.');
        }
        if ($task === null) {
            throw new UnprocessableEntityHttpException('Task not found.');
        }

        return $task;
    }

    private function parseDate(?string $value): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            throw new UnprocessableEntityHttpException('Invalid datetime.');
        }
    }
}
