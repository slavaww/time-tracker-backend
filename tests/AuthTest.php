<?php

declare(strict_types=1);

namespace App\Tests;

use App\Command\EnsureSuperadminCommand;
use App\Repository\UserRepository;
use Symfony\Component\Console\Tester\CommandTester;

final class AuthTest extends ApiTestCase
{
    public function testLoginRefreshAndMe(): void
    {
        $this->createUser('dev@example.com', 'password1');
        $this->client->request('POST', '/api/login', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode(['email' => 'dev@example.com', 'password' => 'password1'], JSON_THROW_ON_ERROR));

        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        $login = $this->json();
        self::assertArrayHasKey('refresh_token', $login);

        $this->client->request('GET', '/api/me', server: [
            'HTTP_AUTHORIZATION' => 'Bearer '.$login['token'],
            'HTTP_ACCEPT' => 'application/json',
        ]);
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('full', $this->json()['accessLevel']);
        self::assertSame('dev@example.com', $this->json()['email']);

        $this->client->request('POST', '/api/token/refresh', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode(['refresh_token' => $login['refresh_token']], JSON_THROW_ON_ERROR));
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertArrayHasKey('token', $this->json());
    }

    public function testOnlySuperadminCreatesUsers(): void
    {
        $this->createUser('dev@example.com', 'password1');
        $token = $this->login('dev@example.com', 'password1');
        $this->api('POST', '/api/admin/users', $token, [
            'email' => 'other@example.com',
            'password' => 'password2',
        ], 'application/json');
        self::assertSame(403, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());

        $this->createUser('root@example.com', 'password1', ['ROLE_SUPER_ADMIN']);
        $admin = $this->login('root@example.com', 'password1');
        $created = $this->api('POST', '/api/admin/users', $admin, [
            'email' => 'other@example.com',
            'password' => 'password2',
            'timezone' => 'Europe/Kyiv',
        ], 'application/json');
        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('full', $created['accessLevel']);
        self::assertSame('Europe/Kyiv', $created['timezone']);
        self::assertNull($created['nickname']);
    }

    public function testSuperadminUpdatesUser(): void
    {
        $this->createUser('dev@example.com', 'password1');
        $token = $this->login('dev@example.com', 'password1');
        $this->api('PATCH', '/api/admin/users/00000000-0000-0000-0000-000000000000', $token, [
            'email' => 'dev@example.com',
            'timezone' => 'UTC',
            'accessLevel' => 'full',
        ], 'application/json');
        self::assertSame(403, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());

        $this->createUser('root@example.com', 'password1', ['ROLE_SUPER_ADMIN']);
        $admin = $this->login('root@example.com', 'password1');
        $created = $this->api('POST', '/api/admin/users', $admin, [
            'email' => 'other@example.com',
            'nickname' => 'other',
            'password' => 'password2',
        ], 'application/json');
        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('other', $created['nickname']);

        $updated = $this->api('PATCH', '/api/admin/users/'.$created['id'], $admin, [
            'email' => 'renamed@example.com',
            'nickname' => 'Renamed',
            'timezone' => 'Europe/Kyiv',
            'accessLevel' => 'standard',
            'password' => 'password3',
            'superadmin' => true,
        ], 'application/json');
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('renamed@example.com', $updated['email']);
        self::assertSame('Renamed', $updated['nickname']);
        self::assertSame('Europe/Kyiv', $updated['timezone']);
        self::assertSame('standard', $updated['accessLevel']);
        self::assertContains('ROLE_SUPER_ADMIN', $updated['roles']);

        $this->login('renamed@example.com', 'password3');

        $this->api('POST', '/api/admin/users', $admin, [
            'email' => 'taken@example.com',
            'nickname' => 'taken',
            'password' => 'password2',
        ], 'application/json');
        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());

        $this->api('PATCH', '/api/admin/users/'.$created['id'], $admin, [
            'email' => 'renamed@example.com',
            'nickname' => 'Taken',
            'timezone' => 'UTC',
            'accessLevel' => 'full',
            'superadmin' => true,
        ], 'application/json');
        self::assertSame(422, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
    }

    public function testEnsureSuperadminIsIdempotent(): void
    {
        $_SERVER['SUPERADMIN_EMAIL'] = 'root@example.com';
        $_SERVER['SUPERADMIN_PASSWORD'] = 'supersecret';
        /** @var EnsureSuperadminCommand $command */
        $command = static::getContainer()->get(EnsureSuperadminCommand::class);
        $tester = new CommandTester($command);
        $tester->execute([]);
        self::assertSame(0, $tester->getStatusCode());
        $tester->execute([]);
        self::assertStringContainsString('already exists', $tester->getDisplay());

        /** @var UserRepository $users */
        $users = static::getContainer()->get(UserRepository::class);
        $user = $users->findOneByEmail('root@example.com');
        self::assertNotNull($user);
        self::assertContains('ROLE_SUPER_ADMIN', $user->getRoles());
        self::assertSame('full', $user->getAccessLevel()->value);
    }
}
