<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Enum\AccessLevel;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Reserved for future basic/standard/full checks. Every account is full today,
 * so any FEATURE_* attribute is allowed for an authenticated full user.
 *
 * @extends Voter<string, mixed>
 */
final class FeatureVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, 'FEATURE_');
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        return $user->getAccessLevel() === AccessLevel::Full;
    }
}
