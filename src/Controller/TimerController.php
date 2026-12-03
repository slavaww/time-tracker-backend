<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\StartTimerRequest;
use App\Dto\StopTimerRequest;
use App\Entity\User;
use App\TimeTracking\TimeEntryNormalizer;
use App\TimeTracking\TimeEntryService;
use App\TimeTracking\TimerAlreadyRunning;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class TimerController extends AbstractController
{
    public function __construct(
        private readonly TimeEntryService $timeEntries,
        private readonly TimeEntryNormalizer $normalizer,
    ) {
    }

    #[Route('/api/timer/current', name: 'api_timer_current', methods: ['GET'])]
    public function current(): JsonResponse
    {
        $user = $this->requireUser();
        $running = $this->timeEntries->current($user);

        return new JsonResponse([
            'entry' => $running !== null ? $this->normalizer->normalize($running) : null,
        ]);
    }

    #[Route('/api/timer/start', name: 'api_timer_start', methods: ['POST'])]
    public function start(#[MapRequestPayload(mapWhenEmpty: true)] StartTimerRequest $request): JsonResponse
    {
        $user = $this->requireUser();
        try {
            $entry = $this->timeEntries->start($user, $request);
        } catch (TimerAlreadyRunning $exception) {
            return new JsonResponse([
                'message' => $exception->getMessage(),
                'entry' => $this->normalizer->normalize($exception->entry),
            ], JsonResponse::HTTP_CONFLICT);
        }

        return new JsonResponse($this->normalizer->normalize($entry), JsonResponse::HTTP_CREATED);
    }

    #[Route('/api/timer/stop', name: 'api_timer_stop', methods: ['POST'])]
    public function stop(#[MapRequestPayload(mapWhenEmpty: true)] StopTimerRequest $request): JsonResponse
    {
        $entry = $this->timeEntries->stop($this->requireUser(), $request->endedAt);

        return new JsonResponse($this->normalizer->normalize($entry));
    }

    private function requireUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
