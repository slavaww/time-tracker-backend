<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateUserRequest;
use App\Dto\UpdateUserRequest;
use App\Entity\User;
use App\Enum\AccessLevel;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[IsGranted('ROLE_SUPER_ADMIN')]
final class AdminUserController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    #[Route('/api/admin/users', name: 'api_admin_users_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $payload = array_map($this->present(...), $this->users->findBy([], ['email' => 'ASC']));

        return new JsonResponse($payload);
    }

    #[Route('/api/admin/users', name: 'api_admin_users_create', methods: ['POST'])]
    public function create(#[MapRequestPayload] CreateUserRequest $request): JsonResponse
    {
        $this->assertTimezone($request->timezone);
        $this->assertEmailAvailable($request->email);
        $this->assertNicknameAvailable($request->nickname);

        $user = new User($request->email, $request->timezone);
        $user->setNickname($request->nickname);
        $user->setRoles(['ROLE_USER']);
        $user->setAccessLevel(AccessLevel::Full);
        $user->setPassword($this->hasher->hashPassword($user, $request->password));
        $this->entityManager->persist($user);
        $this->flushUser($user);

        return new JsonResponse($this->present($user), JsonResponse::HTTP_CREATED);
    }

    #[Route('/api/admin/users/{id}', name: 'api_admin_users_update', methods: ['PATCH'])]
    public function update(string $id, #[MapRequestPayload] UpdateUserRequest $request): JsonResponse
    {
        $user = $this->findUser($id);
        $this->assertTimezone($request->timezone);
        $this->assertEmailAvailable($request->email, $user);
        $this->assertNicknameAvailable($request->nickname, $user);
        $this->assertPassword($request->password);
        $this->assertSuperadminChange($user, $request->superadmin);

        $accessLevel = AccessLevel::tryFrom($request->accessLevel);
        if ($accessLevel === null) {
            throw new UnprocessableEntityHttpException('Invalid access level.');
        }

        $user->setEmail($request->email);
        $user->setNickname($request->nickname);
        $user->setTimezone($request->timezone);
        $user->setAccessLevel($accessLevel);
        $user->setRoles($request->superadmin ? ['ROLE_SUPER_ADMIN'] : ['ROLE_USER']);
        if ($request->password !== null && $request->password !== '') {
            $user->setPassword($this->hasher->hashPassword($user, $request->password));
        }
        $this->flushUser($user);

        return new JsonResponse($this->present($user));
    }

    private function findUser(string $id): User
    {
        $user = Uuid::isValid($id) ? $this->users->find(Uuid::fromString($id)) : null;
        if (!$user instanceof User) {
            throw $this->createNotFoundException('User not found.');
        }

        return $user;
    }

    private function assertTimezone(string $timezone): void
    {
        try {
            new \DateTimeZone($timezone);
        } catch (\Exception) {
            throw new UnprocessableEntityHttpException('Invalid timezone.');
        }
    }

    private function assertEmailAvailable(string $email, ?User $current = null): void
    {
        $existing = $this->users->findOneByEmail($email);
        if ($existing !== null && !$this->sameUser($existing, $current)) {
            throw new UnprocessableEntityHttpException('Email is already registered.');
        }
    }

    private function assertNicknameAvailable(?string $nickname, ?User $current = null): void
    {
        $nickname = $nickname === null ? '' : trim($nickname);
        if ($nickname === '') {
            return;
        }

        $existing = $this->users->findOneByNickname($nickname);
        if ($existing !== null && !$this->sameUser($existing, $current)) {
            throw new UnprocessableEntityHttpException('Nickname is already taken.');
        }
    }

    private function assertPassword(?string $password): void
    {
        if ($password !== null && $password !== '' && strlen($password) < 8) {
            throw new UnprocessableEntityHttpException('Password must be at least 8 characters.');
        }
    }

    private function assertSuperadminChange(User $user, bool $superadmin): void
    {
        if ($superadmin || !in_array('ROLE_SUPER_ADMIN', $user->getRoles(), true)) {
            return;
        }

        $remaining = 0;
        foreach ($this->users->findAll() as $candidate) {
            if (in_array('ROLE_SUPER_ADMIN', $candidate->getRoles(), true)) {
                ++$remaining;
            }
        }
        if ($remaining <= 1) {
            throw new UnprocessableEntityHttpException('At least one superadmin is required.');
        }
    }

    private function sameUser(User $existing, ?User $current): bool
    {
        return $current?->getId()?->equals($existing->getId()) === true;
    }

    private function flushUser(User $user): void
    {
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            throw new UnprocessableEntityHttpException('Email or nickname is already taken.');
        }
    }

    /** @return array<string, mixed> */
    private function present(User $user): array
    {
        return [
            'id' => (string) $user->getId(),
            'email' => $user->getEmail(),
            'nickname' => $user->getNickname(),
            'roles' => $user->getRoles(),
            'accessLevel' => $user->getAccessLevel()->value,
            'timezone' => $user->getTimezone(),
        ];
    }
}
