<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\RefreshToken;
use App\Entity\User;
use App\Repository\RefreshTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

final class RefreshTokenIssuer
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RefreshTokenRepository $tokens,
        private readonly ClockInterface $clock,
    ) {
    }

    public function issue(User $user): string
    {
        $selector = bin2hex(random_bytes(16));
        $verifier = bin2hex(random_bytes(32));
        $this->entityManager->persist(new RefreshToken(
            $user,
            $selector,
            hash('sha256', $verifier),
            $this->clock->now()->modify('+30 days'),
        ));
        $this->entityManager->flush();

        return $selector.'.'.$verifier;
    }

    public function rotate(string $presented): User
    {
        $parts = explode('.', $presented, 2);
        if (count($parts) !== 2 || strlen($parts[0]) !== 32 || $parts[1] === '') {
            throw new \InvalidArgumentException('Invalid refresh token.');
        }

        $stored = $this->tokens->findOneBySelector($parts[0]);
        if ($stored === null || !hash_equals($stored->getVerifierHash(), hash('sha256', $parts[1]))) {
            throw new \InvalidArgumentException('Invalid refresh token.');
        }
        if ($stored->isExpiredAt($this->clock->now())) {
            $this->entityManager->remove($stored);
            $this->entityManager->flush();
            throw new \InvalidArgumentException('Refresh token expired.');
        }

        $user = $stored->getUser();
        $this->entityManager->remove($stored);
        $this->entityManager->flush();

        return $user;
    }
}
