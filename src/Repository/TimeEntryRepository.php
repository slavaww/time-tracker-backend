<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TimeEntry;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<TimeEntry> */
class TimeEntryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TimeEntry::class);
    }

    public function findOwned(User $user, Uuid $id): ?TimeEntry
    {
        return $this->findOneBy(['id' => $id, 'user' => $user]);
    }

    public function findRunning(User $user): ?TimeEntry
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.user = :user')
            ->andWhere('t.endedAt IS NULL')
            ->andWhere('t.deletedAt IS NULL')
            ->setParameter('user', $user)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Entries that overlap [from, to). Includes soft-deleted rows only when $includeDeleted is true.
     *
     * @return list<TimeEntry>
     */
    public function findOverlapping(User $user, \DateTimeImmutable $from, \DateTimeImmutable $to, ?Uuid $clientId = null, bool $includeDeleted = false): array
    {
        $qb = $this->createQueryBuilder('t')
            ->andWhere('t.user = :user')
            ->andWhere('t.startedAt < :to')
            ->andWhere('(t.endedAt IS NULL OR t.endedAt > :from)')
            ->setParameter('user', $user)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('t.startedAt', 'ASC');

        if (!$includeDeleted) {
            $qb->andWhere('t.deletedAt IS NULL');
        }
        if ($clientId !== null) {
            $qb->andWhere('IDENTITY(t.client) = :clientId')
                ->setParameter('clientId', $clientId->toRfc4122());
        }

        return $qb->getQuery()->getResult();
    }
}
