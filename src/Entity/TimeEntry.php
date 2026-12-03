<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Doctrine\OwnedByUser;
use App\Repository\TimeEntryRepository;
use App\State\SoftDeleteTimeEntryProcessor;
use Doctrine\ORM\Mapping as ORM;
use App\Doctrine\UuidStringType;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TimeEntryRepository::class)]
#[ORM\Table(name: 'time_entry')]
#[ORM\Index(name: 'idx_time_entry_user_started', columns: ['user_id', 'started_at'])]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(),
        new Patch(),
        new Delete(processor: SoftDeleteTimeEntryProcessor::class),
    ],
    security: "is_granted('ROLE_USER')",
    order: ['startedAt' => 'DESC'],
)]
class TimeEntry implements OwnedByUser
{
    #[ORM\Id]
    #[ORM\Column(type: UuidStringType::NAME, unique: true)]
    private ?Uuid $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Client $client = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Project $project = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Task $task = null;

    #[ORM\Column(length: 2000)]
    private string $description = '';

    #[ORM\Column]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $endedAt = null;

    #[ORM\Column]
    private bool $billable = true;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    private bool $preserveUpdatedAt = false;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->id ??= Uuid::v7();
        if (!$this->preserveUpdatedAt) {
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function assignId(Uuid $id): void
    {
        if ($this->id !== null) {
            return;
        }
        $this->id = $id;
    }

    public function setId(Uuid|string $id): void
    {
        $this->assignId($id instanceof Uuid ? $id : Uuid::fromString($id));
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function assignUser(User $user): void
    {
        $this->user = $user;
    }

    public function getClient(): ?Client
    {
        return $this->client;
    }

    public function setClient(?Client $client): void
    {
        $this->client = $client;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): void
    {
        $this->project = $project;
    }

    public function getTask(): ?Task
    {
        return $this->task;
    }

    public function setTask(?Task $task): void
    {
        $this->task = $task;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function setStartedAt(\DateTimeImmutable $startedAt): void
    {
        $this->startedAt = $startedAt->setTimezone(new \DateTimeZone('UTC'));
    }

    public function getEndedAt(): ?\DateTimeImmutable
    {
        return $this->endedAt;
    }

    public function setEndedAt(?\DateTimeImmutable $endedAt): void
    {
        $this->endedAt = $endedAt?->setTimezone(new \DateTimeZone('UTC'));
    }

    public function isBillable(): bool
    {
        return $this->billable;
    }

    public function setBillable(bool $billable): void
    {
        $this->billable = $billable;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function markUpdated(\DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt->setTimezone(new \DateTimeZone('UTC'));
    }

    public function shouldPreserveUpdatedAt(): bool
    {
        return $this->preserveUpdatedAt;
    }

    public function setPreserveUpdatedAt(bool $preserveUpdatedAt): void
    {
        $this->preserveUpdatedAt = $preserveUpdatedAt;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function markDeleted(\DateTimeImmutable $deletedAt): void
    {
        $this->deletedAt = $deletedAt->setTimezone(new \DateTimeZone('UTC'));
        if ($this->endedAt === null) {
            $this->endedAt = $this->deletedAt;
        }
    }

    public function close(\DateTimeImmutable $endedAt): void
    {
        $endedAt = $endedAt->setTimezone(new \DateTimeZone('UTC'));
        if ($this->startedAt !== null && $endedAt <= $this->startedAt) {
            $endedAt = $this->startedAt->modify('+1 second');
        }
        $this->endedAt = $endedAt;
    }

    public function normalizeHierarchy(): void
    {
        if ($this->task !== null) {
            $this->project = $this->task->getProject();
            $this->client = $this->project?->getClient();
        } elseif ($this->project !== null) {
            $this->client = $this->project->getClient();
        }

        if ($this->project !== null && $this->client !== null && $this->project->getClient()?->getId()?->equals($this->client->getId()) !== true) {
            throw new UnprocessableEntityHttpException('Project does not belong to the client.');
        }
        if ($this->task !== null && $this->project !== null && $this->task->getProject()?->getId()?->equals($this->project->getId()) !== true) {
            throw new UnprocessableEntityHttpException('Task does not belong to the project.');
        }
    }

    public function assertChronology(): void
    {
        if ($this->startedAt === null) {
            throw new UnprocessableEntityHttpException('startedAt is required.');
        }
        if ($this->endedAt !== null && $this->endedAt <= $this->startedAt) {
            throw new UnprocessableEntityHttpException('endedAt must be after startedAt.');
        }
    }

    public function isRunning(): bool
    {
        return $this->endedAt === null && $this->deletedAt === null;
    }
}
