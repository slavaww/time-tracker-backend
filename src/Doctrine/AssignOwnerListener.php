<?php

declare(strict_types=1);

namespace App\Doctrine;

use App\Entity\TimeEntry;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

#[AsDoctrineListener(event: Events::prePersist)]
#[AsDoctrineListener(event: Events::preUpdate)]
final class AssignOwnerListener
{
    public function __construct(
        private readonly Security $security,
        private readonly OwnershipChecker $checker,
    ) {
    }

    public function prePersist(PrePersistEventArgs $args): void
    {
        $this->prepare($args->getObject());
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        $this->prepare($entity);
        if ($entity instanceof TimeEntry && !$entity->shouldPreserveUpdatedAt()) {
            $entity->markUpdated(new \DateTimeImmutable());
            $em = $args->getObjectManager();
            $em->getUnitOfWork()->recomputeSingleEntityChangeSet($em->getClassMetadata(TimeEntry::class), $entity);
        }
    }

    private function prepare(object $entity): void
    {
        if (!$entity instanceof OwnedByUser) {
            return;
        }
        if ($entity->getUser() === null) {
            $user = $this->security->getUser();
            if (!$user instanceof User) {
                throw new AccessDeniedHttpException('Authentication required.');
            }
            $entity->assignUser($user);
        }
        $this->checker->assert($entity);
    }
}
