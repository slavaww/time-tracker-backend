<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Client;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\TimeEntry;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class ReportTest extends ApiTestCase
{
    public function testReportGroupsHoursAndAppliesFreeHours(): void
    {
        $user = $this->createUser('dev@example.com', 'password1');
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $client = new Client();
        $client->assignUser($user);
        $client->setName('Acme');
        $client->setHourlyRateAmount('120.00');
        $client->setCurrency('USD');
        $client->setFreeHoursPerMonth('1.00');
        $project = new Project();
        $project->assignUser($user);
        $project->setClient($client);
        $project->setName('Website');
        $task = new Task();
        $task->assignUser($user);
        $task->setProject($project);
        $task->setName('Layout');
        $em->persist($client);
        $em->persist($project);
        $em->persist($task);
        $em->flush();

        $this->entry($em, $user, $client, $project, $task, '2026-09-30T10:00:00+00:00', '2026-09-30T12:00:00+00:00', true);
        $this->entry($em, $user, $client, $project, $task, '2026-10-01T00:00:00+00:00', '2026-10-01T00:30:00+00:00', true);
        $this->entry($em, $user, $client, $project, $task, '2026-10-01T01:00:00+00:00', '2026-10-01T01:45:00+00:00', true);
        $this->entry($em, $user, $client, $project, $task, '2026-10-01T02:00:00+00:00', '2026-10-01T02:10:00+00:00', false);
        $em->flush();

        $token = $this->login('dev@example.com', 'password1');
        $report = $this->api('GET', '/api/reports?period=day&date=2026-10-01&groupBy=client', $token);
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame(5100, $report['totalSeconds']);
        self::assertSame(4500, $report['billableSeconds']);
        self::assertSame(3600, $report['freeSeconds']);
        self::assertSame('30.00', $report['amount']);
        self::assertSame('USD', $report['currency']);
        self::assertSame('Acme', $report['groups'][0]['name']);
        self::assertSame('Website', $report['groups'][0]['children'][0]['name']);
        self::assertSame('Layout', $report['groups'][0]['children'][0]['children'][0]['name']);

        $byProject = $this->api('GET', '/api/reports?from=2026-10-01&to=2026-10-01&groupBy=project&clientId='.$client->getId(), $token);
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('project', $byProject['groups'][0]['type']);
        self::assertSame('30.00', $byProject['amount']);
        self::assertSame('Acme', $byProject['groups'][0]['clientName']);
    }

    private function entry(
        EntityManagerInterface $em,
        User $user,
        Client $client,
        Project $project,
        Task $task,
        string $start,
        string $end,
        bool $billable,
    ): void {
        $entry = new TimeEntry();
        $entry->assignUser($user);
        $entry->setClient($client);
        $entry->setProject($project);
        $entry->setTask($task);
        $entry->setDescription('work');
        $entry->setBillable($billable);
        $entry->setStartedAt(new \DateTimeImmutable($start));
        $entry->setEndedAt(new \DateTimeImmutable($end));
        $em->persist($entry);
    }
}
