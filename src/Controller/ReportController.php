<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\ReportQuery;
use App\Entity\User;
use App\Report\ReportBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ReportController extends AbstractController
{
    public function __construct(private readonly ReportBuilder $reports)
    {
    }

    #[Route('/api/reports', name: 'api_reports', methods: ['GET'])]
    public function __invoke(#[MapQueryString] ReportQuery $query = new ReportQuery()): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return new JsonResponse($this->reports->build($user, $query));
    }
}
