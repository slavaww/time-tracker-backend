<?php

declare(strict_types=1);

namespace App\Tests;

final class HealthTest extends ApiTestCase
{
    public function testHealthIsPublic(): void
    {
        $this->client->request('GET', '/api/health');

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(['status' => 'ok'], $this->json());
    }
}
