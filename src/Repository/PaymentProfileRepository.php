<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PaymentProfile;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<PaymentProfile> */
class PaymentProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PaymentProfile::class);
    }

    public function findOwned(User $user, Uuid $id): ?PaymentProfile
    {
        return $this->findOneBy(['id' => $id, 'user' => $user]);
    }

    /** @return list<PaymentProfile> */
    public function findDefaults(User $user): array
    {
        return $this->findBy(['user' => $user, 'isDefault' => true]);
    }
}
