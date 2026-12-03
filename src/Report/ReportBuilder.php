<?php

declare(strict_types=1);

namespace App\Report;

use App\Dto\ReportQuery;
use App\Entity\Client;
use App\Entity\TimeEntry;
use App\Entity\User;
use App\Repository\TimeEntryRepository;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Uid\Uuid;

final class ReportBuilder
{
    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(User $user, ReportQuery $query): array
    {
        $timezone = $this->timezone($user);
        [$from, $to] = $this->range($query, $timezone);
        $clientId = $this->clientId($query->clientId);

        $monthFrom = $this->startOfMonth($from, $timezone);
        $monthTo = $this->startOfNextMonth($to->modify('-1 second'), $timezone);
        $entries = $this->entries->findOverlapping($user, $monthFrom, $monthTo, $clientId);

        $segments = $this->assignFreeSeconds($entries, $timezone);
        $tree = [];

        foreach ($entries as $entry) {
            if ($entry->getDeletedAt() !== null) {
                continue;
            }
            $contribution = $this->contribution($entry, $segments[(string) $entry->getId()] ?? [], $from, $to);
            if ($contribution['seconds'] === 0) {
                continue;
            }
            $this->place($tree, $entry, $contribution);
        }

        $groups = [];
        foreach ($tree as $clientNode) {
            $client = $clientNode['client'];
            $node = $this->nodeFrom($clientNode, 'client', $client?->getId(), $client?->getName() ?? 'No client');
            $this->finalize($node, $client?->getHourlyRateAmount(), $client?->getCurrency());
            $groups[] = $node;
        }

        usort($groups, static fn (ReportNode $a, ReportNode $b) => strcasecmp($a->name, $b->name));
        $groups = $this->reshape($groups, $query->groupBy);

        return $this->envelope($from, $to, $query->groupBy, $groups);
    }

    /** @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable} */
    private function range(ReportQuery $query, \DateTimeZone $timezone): array
    {
        if ($query->from !== null || $query->to !== null) {
            if ($query->from === null || $query->to === null) {
                throw new UnprocessableEntityHttpException('Both from and to are required.');
            }
            $from = $this->localStart($query->from, $timezone);
            $to = $this->localStart($query->to, $timezone)->modify('+1 day');
            if ($to <= $from) {
                throw new UnprocessableEntityHttpException('to must be on or after from.');
            }

            return [$from, $to];
        }

        if ($query->period === null || $query->date === null) {
            throw new UnprocessableEntityHttpException('Provide from/to or period and date.');
        }

        $anchor = $this->localStart($query->date, $timezone);

        $weekStart = $this->startOfWeek($anchor, $timezone);

        return match ($query->period) {
            'day' => [$anchor, $anchor->modify('+1 day')],
            'week' => [$weekStart, $weekStart->modify('+7 days')],
            'month' => [$this->startOfMonth($anchor, $timezone), $this->startOfNextMonth($anchor, $timezone)],
            default => throw new UnprocessableEntityHttpException('Unknown period.'),
        };
    }

    /**
     * @param list<TimeEntry> $entries
     *
     * @return array<string, list<array{start: \DateTimeImmutable, end: \DateTimeImmutable, free: int}>>
     */
    private function assignFreeSeconds(array $entries, \DateTimeZone $timezone): array
    {
        /** @var array<string, list<array{entryId: string, start: \DateTimeImmutable, end: \DateTimeImmutable, billable: bool, client: ?Client}>> $buckets */
        $buckets = [];
        foreach ($entries as $entry) {
            if (!$entry->isBillable() || $entry->getDeletedAt() !== null || $entry->getClient() === null) {
                continue;
            }
            foreach ($this->monthSegments($entry, $timezone) as $segment) {
                $key = (string) $entry->getClient()->getId().'|'.$segment['month'];
                $buckets[$key][] = [
                    'entryId' => (string) $entry->getId(),
                    'start' => $segment['start'],
                    'end' => $segment['end'],
                    'billable' => true,
                    'client' => $entry->getClient(),
                ];
            }
        }

        /** @var array<string, list<array{start: \DateTimeImmutable, end: \DateTimeImmutable, free: int}>> $assigned */
        $assigned = [];
        foreach ($buckets as $segments) {
            usort($segments, static fn (array $a, array $b) => $a['start'] <=> $b['start']);
            $allowance = $this->allowanceSeconds($segments[0]['client']);
            foreach ($segments as $segment) {
                $length = $segment['end']->getTimestamp() - $segment['start']->getTimestamp();
                $free = min($allowance, max(0, $length));
                $allowance -= $free;
                $assigned[$segment['entryId']][] = [
                    'start' => $segment['start'],
                    'end' => $segment['end'],
                    'free' => $free,
                ];
            }
        }

        return $assigned;
    }

    /**
     * @param list<array{start: \DateTimeImmutable, end: \DateTimeImmutable, free: int}> $segments
     *
     * @return array{seconds: int, billableSeconds: int, freeSeconds: int}
     */
    private function contribution(TimeEntry $entry, array $segments, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $end = $entry->getEndedAt() ?? $this->clock->now();
        $start = $entry->getStartedAt() ?? $end;
        $overlap = $this->overlapSeconds($start, $end, $from, $to);
        if ($overlap === 0) {
            return ['seconds' => 0, 'billableSeconds' => 0, 'freeSeconds' => 0];
        }

        $free = 0;
        foreach ($segments as $segment) {
            $free += $this->freeInside($segment['start'], $segment['end'], $segment['free'], $from, $to);
        }

        return [
            'seconds' => $overlap,
            'billableSeconds' => $entry->isBillable() ? $overlap : 0,
            'freeSeconds' => $entry->isBillable() ? min($free, $overlap) : 0,
        ];
    }

    /**
     * @param array<string, array{client: ?Client, seconds: int, billableSeconds: int, freeSeconds: int, projects: array<string, array{project: mixed, seconds: int, billableSeconds: int, freeSeconds: int, tasks: array<string, array{task: mixed, seconds: int, billableSeconds: int, freeSeconds: int}>}>}> $tree
     * @param array{seconds: int, billableSeconds: int, freeSeconds: int} $contribution
     */
    private function place(array &$tree, TimeEntry $entry, array $contribution): void
    {
        $client = $entry->getClient();
        $clientKey = $client?->getId() !== null ? (string) $client->getId() : 'none';
        $project = $entry->getProject();
        $projectKey = $project?->getId() !== null ? (string) $project->getId() : 'none';
        $task = $entry->getTask();
        $taskKey = $task?->getId() !== null ? (string) $task->getId() : 'none';

        $tree[$clientKey] ??= ['client' => $client, 'seconds' => 0, 'billableSeconds' => 0, 'freeSeconds' => 0, 'projects' => []];
        $tree[$clientKey]['projects'][$projectKey] ??= ['project' => $project, 'seconds' => 0, 'billableSeconds' => 0, 'freeSeconds' => 0, 'tasks' => []];
        $tree[$clientKey]['projects'][$projectKey]['tasks'][$taskKey] ??= ['task' => $task, 'seconds' => 0, 'billableSeconds' => 0, 'freeSeconds' => 0];

        $this->add($tree[$clientKey], $contribution);
        $this->add($tree[$clientKey]['projects'][$projectKey], $contribution);
        $this->add($tree[$clientKey]['projects'][$projectKey]['tasks'][$taskKey], $contribution);
    }

    /** @param array{seconds: int, billableSeconds: int, freeSeconds: int} $bucket
     *  @param array{seconds: int, billableSeconds: int, freeSeconds: int} $contribution
     */
    private function add(array &$bucket, array $contribution): void
    {
        $bucket['seconds'] += $contribution['seconds'];
        $bucket['billableSeconds'] += $contribution['billableSeconds'];
        $bucket['freeSeconds'] += $contribution['freeSeconds'];
    }

    /** @param array{seconds: int, billableSeconds: int, freeSeconds: int, projects?: array<string, mixed>, tasks?: array<string, mixed>} $bucket */
    private function nodeFrom(array $bucket, string $type, ?Uuid $id, string $name, ?Client $client = null, mixed $project = null): ReportNode
    {
        $node = new ReportNode($type, $id !== null ? (string) $id : null, $name);
        $node->seconds = $bucket['seconds'];
        $node->billableSeconds = $bucket['billableSeconds'];
        $node->freeSeconds = $bucket['freeSeconds'];
        if ($client !== null) {
            $node->clientId = $client->getId() !== null ? (string) $client->getId() : null;
            $node->clientName = $client->getName();
        }
        if ($project !== null && is_object($project) && method_exists($project, 'getId')) {
            $node->projectId = $project->getId() !== null ? (string) $project->getId() : null;
            $node->projectName = $project->getName();
        }

        if ($type === 'client') {
            $node->clientId = $node->id;
            $node->clientName = $node->name;
            foreach ($bucket['projects'] ?? [] as $projectBucket) {
                $projectEntity = $projectBucket['project'];
                $child = $this->nodeFrom(
                    $projectBucket,
                    'project',
                    $projectEntity?->getId(),
                    $projectEntity?->getName() ?? 'No project',
                    $bucket['client'] ?? null,
                    $projectEntity,
                );
                foreach ($projectBucket['tasks'] ?? [] as $taskBucket) {
                    $taskEntity = $taskBucket['task'];
                    $child->children[] = $this->nodeFrom(
                        $taskBucket,
                        'task',
                        $taskEntity?->getId(),
                        $taskEntity?->getName() ?? 'No task',
                        $bucket['client'] ?? null,
                        $projectEntity,
                    );
                }
                usort($child->children, static fn (ReportNode $a, ReportNode $b) => strcasecmp($a->name, $b->name));
                $node->children[] = $child;
            }
            usort($node->children, static fn (ReportNode $a, ReportNode $b) => strcasecmp($a->name, $b->name));
        }

        return $node;
    }

    private function finalize(ReportNode $node, ?string $rate, ?string $currency): void
    {
        if ($rate !== null && $currency !== null) {
            $chargeable = max(0, $node->billableSeconds - $node->freeSeconds);
            $node->amount = bcmul(bcdiv((string) $chargeable, '3600', 8), $rate, 2);
            $node->currency = $currency;
        }
        foreach ($node->children as $child) {
            $this->finalize($child, $rate, $currency);
        }
    }

    /**
     * @param list<ReportNode> $clients
     *
     * @return list<ReportNode>
     */
    private function reshape(array $clients, string $groupBy): array
    {
        if ($groupBy === 'client') {
            return $clients;
        }

        $projects = [];
        foreach ($clients as $client) {
            foreach ($client->children as $project) {
                $projects[] = $project;
            }
        }
        usort($projects, static fn (ReportNode $a, ReportNode $b) => strcasecmp($a->name, $b->name));
        if ($groupBy === 'project') {
            return $projects;
        }

        $tasks = [];
        foreach ($projects as $project) {
            foreach ($project->children as $task) {
                $tasks[] = $task;
            }
        }
        usort($tasks, static fn (ReportNode $a, ReportNode $b) => strcasecmp($a->name, $b->name));

        return $tasks;
    }

    /**
     * @param list<ReportNode> $groups
     *
     * @return array<string, mixed>
     */
    private function envelope(\DateTimeImmutable $from, \DateTimeImmutable $to, string $groupBy, array $groups): array
    {
        $totalSeconds = 0;
        $billableSeconds = 0;
        $freeSeconds = 0;
        $currencies = [];
        $amount = '0.00';
        $hasAmount = false;
        foreach ($groups as $group) {
            $totalSeconds += $group->seconds;
            $billableSeconds += $group->billableSeconds;
            $freeSeconds += $group->freeSeconds;
            if ($group->amount !== null && $group->currency !== null) {
                $currencies[$group->currency] = true;
                $amount = bcadd($amount, $group->amount, 2);
                $hasAmount = true;
            }
        }

        $currency = count($currencies) === 1 ? (string) array_key_first($currencies) : null;

        return [
            'from' => $from->format(\DATE_ATOM),
            'to' => $to->format(\DATE_ATOM),
            'groupBy' => $groupBy,
            'totalSeconds' => $totalSeconds,
            'billableSeconds' => $billableSeconds,
            'freeSeconds' => $freeSeconds,
            'amount' => $hasAmount && $currency !== null ? $amount : null,
            'currency' => $currency,
            'groups' => array_map(static fn (ReportNode $node) => $node->toArray($groupBy !== 'task'), $groups),
        ];
    }

    /** @return list<array{start: \DateTimeImmutable, end: \DateTimeImmutable, month: string}> */
    private function monthSegments(TimeEntry $entry, \DateTimeZone $timezone): array
    {
        $start = $entry->getStartedAt();
        $end = $entry->getEndedAt() ?? $this->clock->now();
        if ($start === null || $end <= $start) {
            return [];
        }

        $segments = [];
        $cursor = $start;
        while ($cursor < $end) {
            $local = $cursor->setTimezone($timezone);
            $nextMonth = $local->modify('first day of next month')->setTime(0, 0)->setTimezone(new \DateTimeZone('UTC'));
            $segmentEnd = $nextMonth < $end ? $nextMonth : $end;
            if ($segmentEnd <= $cursor) {
                break;
            }
            $segments[] = ['start' => $cursor, 'end' => $segmentEnd, 'month' => $local->format('Y-m')];
            $cursor = $segmentEnd;
        }

        return $segments;
    }

    private function freeInside(\DateTimeImmutable $start, \DateTimeImmutable $end, int $free, \DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        if ($free <= 0) {
            return 0;
        }
        $freeEnd = $start->modify(sprintf('+%d seconds', $free));

        return $this->overlapSeconds($start, $freeEnd < $end ? $freeEnd : $end, $from, $to);
    }

    private function overlapSeconds(\DateTimeImmutable $start, \DateTimeImmutable $end, \DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        $left = $start > $from ? $start : $from;
        $right = $end < $to ? $end : $to;
        if ($right <= $left) {
            return 0;
        }

        return $right->getTimestamp() - $left->getTimestamp();
    }

    private function allowanceSeconds(?Client $client): int
    {
        $hours = $client?->getFreeHoursPerMonth();
        if ($hours === null || $hours === '') {
            return 0;
        }

        return (int) round((float) $hours * 3600);
    }

    private function timezone(User $user): \DateTimeZone
    {
        try {
            return new \DateTimeZone($user->getTimezone());
        } catch (\Exception) {
            return new \DateTimeZone('UTC');
        }
    }

    private function localStart(string $date, \DateTimeZone $timezone): \DateTimeImmutable
    {
        $local = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
        if ($local === false) {
            throw new UnprocessableEntityHttpException('Invalid date.');
        }

        return $local->setTimezone(new \DateTimeZone('UTC'));
    }

    private function startOfWeek(\DateTimeImmutable $anchor, \DateTimeZone $timezone): \DateTimeImmutable
    {
        $local = $anchor->setTimezone($timezone);
        $weekday = (int) $local->format('N');

        return $local->modify(sprintf('-%d days', $weekday - 1))->setTime(0, 0)->setTimezone(new \DateTimeZone('UTC'));
    }

    private function startOfMonth(\DateTimeImmutable $instant, \DateTimeZone $timezone): \DateTimeImmutable
    {
        return $instant->setTimezone($timezone)->modify('first day of this month')->setTime(0, 0)->setTimezone(new \DateTimeZone('UTC'));
    }

    private function startOfNextMonth(\DateTimeImmutable $instant, \DateTimeZone $timezone): \DateTimeImmutable
    {
        return $instant->setTimezone($timezone)->modify('first day of next month')->setTime(0, 0)->setTimezone(new \DateTimeZone('UTC'));
    }

    private function clientId(?string $clientId): ?Uuid
    {
        if ($clientId === null || $clientId === '') {
            return null;
        }
        try {
            return Uuid::fromString($clientId);
        } catch (\InvalidArgumentException) {
            throw new UnprocessableEntityHttpException('Invalid clientId.');
        }
    }
}
