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
use App\Repository\ClientRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Doctrine\UuidStringType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ClientRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch(), new Delete()],
    security: "is_granted('ROLE_USER')",
    order: ['name' => 'ASC'],
)]
class Client implements OwnedByUser
{
    #[ORM\Id]
    #[ORM\Column(type: UuidStringType::NAME, unique: true)]
    private ?Uuid $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    private string $name = '';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero]
    private ?string $hourlyRateAmount = null;

    #[ORM\Column(length: 3, nullable: true)]
    #[Assert\Regex(pattern: '/^[A-Z]{3}$/')]
    private ?string $currency = null;

    #[ORM\Column(type: 'decimal', precision: 8, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero]
    private ?string $freeHoursPerMonth = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?PaymentProfile $paymentProfile = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $billingLegalName = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $billingTaxId = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $billingAddress = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email]
    private ?string $billingEmail = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $billingNotes = null;

    #[ORM\Column]
    private bool $archived = false;

    #[ORM\PrePersist]
    public function ensureId(): void
    {
        $this->id ??= Uuid::v7();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function assignUser(User $user): void
    {
        $this->user = $user;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getHourlyRateAmount(): ?string
    {
        return $this->hourlyRateAmount;
    }

    public function setHourlyRateAmount(?string $hourlyRateAmount): void
    {
        $this->hourlyRateAmount = $hourlyRateAmount;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(?string $currency): void
    {
        $this->currency = $currency !== null ? strtoupper($currency) : null;
    }

    public function getFreeHoursPerMonth(): ?string
    {
        return $this->freeHoursPerMonth;
    }

    public function setFreeHoursPerMonth(?string $freeHoursPerMonth): void
    {
        $this->freeHoursPerMonth = $freeHoursPerMonth;
    }

    public function getPaymentProfile(): ?PaymentProfile
    {
        return $this->paymentProfile;
    }

    public function setPaymentProfile(?PaymentProfile $paymentProfile): void
    {
        $this->paymentProfile = $paymentProfile;
    }

    public function getBillingLegalName(): ?string
    {
        return $this->billingLegalName;
    }

    public function setBillingLegalName(?string $billingLegalName): void
    {
        $this->billingLegalName = $billingLegalName;
    }

    public function getBillingTaxId(): ?string
    {
        return $this->billingTaxId;
    }

    public function setBillingTaxId(?string $billingTaxId): void
    {
        $this->billingTaxId = $billingTaxId;
    }

    public function getBillingAddress(): ?string
    {
        return $this->billingAddress;
    }

    public function setBillingAddress(?string $billingAddress): void
    {
        $this->billingAddress = $billingAddress;
    }

    public function getBillingEmail(): ?string
    {
        return $this->billingEmail;
    }

    public function setBillingEmail(?string $billingEmail): void
    {
        $this->billingEmail = $billingEmail;
    }

    public function getBillingNotes(): ?string
    {
        return $this->billingNotes;
    }

    public function setBillingNotes(?string $billingNotes): void
    {
        $this->billingNotes = $billingNotes;
    }

    public function isArchived(): bool
    {
        return $this->archived;
    }

    public function setArchived(bool $archived): void
    {
        $this->archived = $archived;
    }
}
