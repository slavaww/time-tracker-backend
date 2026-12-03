<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\SyncTimeEntriesRequest;
use App\Entity\User;
use App\TimeTracking\TimeEntryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class SyncTimeEntryController extends AbstractController
{
    public function __construct(private readonly TimeEntryService $timeEntries)
    {
    }

    #[Route('/api/sync/time-entries', name: 'api_sync_time_entries', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] SyncTimeEntriesRequest $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $result = $this->timeEntries->sync($user, $request->entries);

        return new JsonResponse(
            ['results' => $result['results']],
            $result['conflict'] ? JsonResponse::HTTP_CONFLICT : JsonResponse::HTTP_OK,
        );
    }
}
