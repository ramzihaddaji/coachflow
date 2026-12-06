<?php

declare(strict_types=1);

namespace App\Exercise\Security;

use App\Exercise\Entity\Exercise;
use App\Identity\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Exercise>
 */
final class ExerciseVoter extends Voter
{
    public const VIEW = 'EXERCISE_VIEW';
    public const EDIT = 'EXERCISE_EDIT';
    public const ARCHIVE = 'EXERCISE_ARCHIVE';
    public const RESTORE = 'EXERCISE_RESTORE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::ARCHIVE, self::RESTORE], true)
            && $subject instanceof Exercise;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        /** @var Exercise $exercise */
        $exercise = $subject;

        return $exercise->getCoach()->getId()->equals($user->getId());
    }
}
