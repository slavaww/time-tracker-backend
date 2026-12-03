<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\AccessLevel;
use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Doctrine\UuidStringType;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\Column(type: UuidStringType::NAME, unique: true)]
    private ?Uuid $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    #[ORM\Column(length: 80, unique: true, nullable: true)]
    private ?string $nickname = null;

    #[ORM\Column]
    private string $password;

    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column(enumType: AccessLevel::class)]
    private AccessLevel $accessLevel = AccessLevel::Full;

    #[ORM\Column(length: 64)]
    private string $timezone = 'UTC';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $email, string $timezone = 'UTC')
    {
        $this->email = mb_strtolower(trim($email));
        $this->timezone = $timezone;
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PrePersist]
    public function ensureId(): void
    {
        $this->id ??= Uuid::v7();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = mb_strtolower(trim($email));
    }

    public function getNickname(): ?string
    {
        return $this->nickname;
    }

    public function setNickname(?string $nickname): void
    {
        $nickname = $nickname === null ? null : trim($nickname);
        $this->nickname = $nickname === '' ? null : $nickname;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): void
    {
        $this->roles = array_values(array_unique($roles));
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function eraseCredentials(): void
    {
    }

    public function getAccessLevel(): AccessLevel
    {
        return $this->accessLevel;
    }

    public function setAccessLevel(AccessLevel $accessLevel): void
    {
        $this->accessLevel = $accessLevel;
    }

    public function getTimezone(): string
    {
        return $this->timezone;
    }

    public function setTimezone(string $timezone): void
    {
        $this->timezone = $timezone;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
