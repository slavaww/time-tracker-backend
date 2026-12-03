<?php

declare(strict_types=1);

namespace App\Doctrine;

use App\Entity\Client;
use App\Entity\PaymentProfile;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\TimeEntry;
use App\Repository\PaymentProfileRepository;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class OwnershipChecker
{
    public function __construct(
        private readonly PaymentProfileRepository $paymentProfiles,
        private readonly RunningTimerGuard $runningTimers,
    ) {
    }

    public function assert(object $entity): void
    {
        if (!$entity instanceof OwnedByUser || $entity->getUser() === null) {
            return;
        }

        $owner = $entity->getUser();

        if ($entity instanceof Project) {
            $client = $entity->getClient();
            if ($client === null || $client->getUser()?->getId()?->equals($owner->getId()) !== true) {
                throw new UnprocessableEntityHttpException('Client not found.');
            }
        }

        if ($entity instanceof Task) {
            $project = $entity->getProject();
            if ($project === null || $project->getUser()?->getId()?->equals($owner->getId()) !== true) {
                throw new UnprocessableEntityHttpException('Project not found.');
            }
            foreach ($entity->getTags() as $tag) {
                if ($tag->getUser()?->getId()?->equals($owner->getId()) !== true) {
                    throw new UnprocessableEntityHttpException('Tag not found.');
                }
            }
        }

        if ($entity instanceof Client && $entity->getPaymentProfile() !== null) {
            if ($entity->getPaymentProfile()->getUser()?->getId()?->equals($owner->getId()) !== true) {
                throw new UnprocessableEntityHttpException('Payment profile not found.');
            }
        }

        if ($entity instanceof PaymentProfile && $entity->isDefault()) {
            foreach ($this->paymentProfiles->findDefaults($owner) as $other) {
                if ($entity->getId() === null || $other->getId()?->equals($entity->getId()) !== true) {
                    $other->setIsDefault(false);
                }
            }
        }

        if ($entity instanceof TimeEntry) {
            $entity->normalizeHierarchy();
            $entity->assertChronology();
            foreach ([$entity->getClient(), $entity->getProject(), $entity->getTask()] as $related) {
                if ($related !== null && $related->getUser()?->getId()?->equals($owner->getId()) !== true) {
                    throw new UnprocessableEntityHttpException('Related record not found.');
                }
            }
            $this->runningTimers->assertSingle($entity);
        }
    }
}
