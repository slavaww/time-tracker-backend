<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\TimeEntry;
use Doctrine\ORM\EntityManagerInterface;

/** @implements ProcessorInterface<TimeEntry, null> */
final class SoftDeleteTimeEntryProcessor implements ProcessorInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if (!$data instanceof TimeEntry) {
            return null;
        }

        $data->markDeleted(new \DateTimeImmutable());
        $this->entityManager->flush();

        return null;
    }
}
