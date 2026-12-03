<?php

declare(strict_types=1);

namespace App\Tests;

final class CatalogTest extends ApiTestCase
{
    public function testUserOwnsClientsProjectsTasksAndTags(): void
    {
        $this->createUser('a@example.com', 'password1');
        $this->createUser('b@example.com', 'password1');
        $tokenA = $this->login('a@example.com', 'password1');
        $tokenB = $this->login('b@example.com', 'password1');

        $client = $this->api('POST', '/api/clients', $tokenA, ['name' => 'Acme']);
        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        $clientId = $this->resourceId($client);

        $project = $this->api('POST', '/api/projects', $tokenA, [
            'name' => 'Website',
            'client' => '/api/clients/'.$clientId,
        ]);
        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        $projectId = $this->resourceId($project);

        $tag = $this->api('POST', '/api/tags', $tokenA, ['name' => 'bug']);
        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        $tagId = $this->resourceId($tag);

        $task = $this->api('POST', '/api/tasks', $tokenA, [
            'name' => 'Layout',
            'project' => '/api/projects/'.$projectId,
            'tags' => ['/api/tags/'.$tagId],
        ]);
        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());

        $this->api('PATCH', '/api/clients/'.$clientId, $tokenA, ['archived' => true], 'application/merge-patch+json');
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertTrue($this->json()['archived']);

        $visibleToB = $this->api('GET', '/api/clients', $tokenB);
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame([], $this->members($visibleToB));

        $this->api('GET', '/api/clients/'.$clientId, $tokenB);
        self::assertSame(404, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());

        $this->api('POST', '/api/projects', $tokenB, [
            'name' => 'Stolen',
            'client' => '/api/clients/'.$clientId,
        ]);
        self::assertContains($this->client->getResponse()->getStatusCode(), [400, 403, 422], (string) $this->client->getResponse()->getContent());
        self::assertNotEmpty($task);
    }
}
