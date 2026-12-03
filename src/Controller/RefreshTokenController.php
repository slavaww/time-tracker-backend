<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\RefreshRequest;
use App\Security\RefreshTokenIssuer;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class RefreshTokenController
{
    public function __construct(
        private readonly RefreshTokenIssuer $refreshTokens,
        private readonly JWTTokenManagerInterface $jwt,
    ) {
    }

    #[Route('/api/token/refresh', name: 'api_token_refresh', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] RefreshRequest $request): JsonResponse
    {
        try {
            $user = $this->refreshTokens->rotate($request->refresh_token);
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse(['message' => $exception->getMessage()], JsonResponse::HTTP_UNAUTHORIZED);
        }

        return new JsonResponse([
            'token' => $this->jwt->create($user),
            'refresh_token' => $this->refreshTokens->issue($user),
        ]);
    }
}
