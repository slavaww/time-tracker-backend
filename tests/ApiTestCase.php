<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\User;
use App\Enum\AccessLevel;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    private static bool $migrated = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->migrateOnce();
        $this->truncate();
    }

    protected function createUser(string $email, string $password, array $roles = ['ROLE_USER']): User
    {
        $em = $this->em();
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User($email);
        $user->setRoles($roles);
        $user->setAccessLevel(AccessLevel::Full);
        $user->setPassword($hasher->hashPassword($user, $password));
        $em->persist($user);
        $em->flush();

        return $user;
    }

    protected function login(string $email, string $password): string
    {
        $this->client->request('POST', '/api/login', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], content: json_encode(['email' => $email, 'password' => $password], JSON_THROW_ON_ERROR));

        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        $data = $this->json();
        self::assertArrayHasKey('token', $data);

        return $data['token'];
    }

    /** @return array<string, mixed> */
    protected function api(string $method, string $uri, string $token, ?array $body = null, string $contentType = 'application/ld+json'): array
    {
        $this->client->request($method, $uri, server: [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'HTTP_ACCEPT' => str_contains($uri, '/api/clients') || str_contains($uri, '/api/projects') || str_contains($uri, '/api/tasks') || str_contains($uri, '/api/tags') || str_contains($uri, '/api/payment_profiles') || str_contains($uri, '/api/time_entries')
                ? 'application/ld+json'
                : 'application/json',
            'CONTENT_TYPE' => $contentType,
        ], content: $body === null ? null : json_encode($body, JSON_THROW_ON_ERROR));

        return $this->json();
    }

    /** @return array<string, mixed> */
    protected function json(): array
    {
        $decoded = json_decode((string) $this->client->getResponse()->getContent(), true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<string, mixed> $data */
    protected function resourceId(array $data): string
    {
        if (isset($data['id']) && is_string($data['id']) && !str_contains($data['id'], '/')) {
            return $data['id'];
        }

        return basename((string) ($data['@id'] ?? ''));
    }

    /** @param array<string, mixed> $data
     *  @return list<array<string, mixed>>
     */
    protected function members(array $data): array
    {
        $members = $data['member'] ?? $data['hydra:member'] ?? $data;
        if (!is_array($members) || array_is_list($data) === false && !isset($data['member']) && !isset($data['hydra:member'])) {
            return [];
        }

        return array_values($members);
    }

    private function migrateOnce(): void
    {
        if (self::$migrated) {
            return;
        }

        $application = new Application(self::$kernel);
        $application->setAutoExit(false);
        $application->setCatchExceptions(false);
        $input = new ArrayInput([
            'command' => 'doctrine:migrations:migrate',
            '--no-interaction' => true,
            '--allow-no-migration' => true,
        ]);
        $input->setInteractive(false);
        $application->run($input, new NullOutput());
        self::$migrated = true;
    }

    private function truncate(): void
    {
        $connection = $this->em()->getConnection();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        foreach ($connection->createSchemaManager()->listTableNames() as $table) {
            if ($table === 'doctrine_migration_versions') {
                continue;
            }
            $connection->executeStatement('DELETE FROM `'.$table.'`');
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');
        $this->em()->clear();
    }

    private function em(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        return $em;
    }
}
