<?php

declare(strict_types=1);

namespace App\Tests;

use Symfony\Component\Uid\Uuid;

final class TimerTest extends ApiTestCase
{
    public function testOnlyOneRunningTimerAndSyncConflicts(): void
    {
        $this->createUser('dev@example.com', 'password1');
        $token = $this->login('dev@example.com', 'password1');

        $started = $this->api('POST', '/api/timer/start', $token, [
            'description' => 'Focus',
            'startedAt' => '2026-10-02T09:00:00+00:00',
        ], 'application/json');
        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertNull($started['endedAt']);

        $this->api('POST', '/api/timer/start', $token, ['description' => 'Again'], 'application/json');
        self::assertSame(409, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());

        $stopped = $this->api('POST', '/api/timer/stop', $token, [
            'endedAt' => '2026-10-02T10:00:00+00:00',
        ], 'application/json');
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('2026-10-02T10:00:00+00:00', $stopped['endedAt']);

        $id = (string) Uuid::v7();
        $created = $this->api('POST', '/api/sync/time-entries', $token, [
            'entries' => [[
                'id' => $id,
                'description' => 'Offline',
                'startedAt' => '2026-10-02T11:00:00+00:00',
                'endedAt' => '2026-10-02T12:00:00+00:00',
                'billable' => true,
                'updatedAt' => '2026-10-02T12:00:00+00:00',
            ]],
        ], 'application/json');
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('created', $created['results'][0]['status']);

        $conflict = $this->api('POST', '/api/sync/time-entries', $token, [
            'entries' => [[
                'id' => $id,
                'description' => 'Stale edit',
                'startedAt' => '2026-10-02T11:00:00+00:00',
                'endedAt' => '2026-10-02T12:30:00+00:00',
                'billable' => true,
                'updatedAt' => '2026-10-02T11:30:00+00:00',
            ]],
        ], 'application/json');
        self::assertSame(409, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('conflict', $conflict['results'][0]['status']);
        self::assertSame('Offline', $conflict['results'][0]['entry']['description']);

        $replay = $this->api('POST', '/api/sync/time-entries', $token, [
            'entries' => [[
                'id' => $id,
                'description' => 'Offline',
                'startedAt' => '2026-10-02T11:00:00+00:00',
                'endedAt' => '2026-10-02T12:00:00+00:00',
                'billable' => true,
                'updatedAt' => '2026-10-02T12:00:00+00:00',
            ]],
        ], 'application/json');
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('unchanged', $replay['results'][0]['status']);
    }
}
