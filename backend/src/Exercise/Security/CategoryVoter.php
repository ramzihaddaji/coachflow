<?php

declare(strict_types=1);

namespace App\Exercise\Security;

use App\Exercise\Entity\ExerciseCategory;
use App\Identity\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, ExerciseCategory>
 */
final class CategoryVoter extends Voter
{
    public const VIEW = 'CATEGORY_VIEW';
    public const EDIT = 'CATEGORY_EDIT';
    public const ARCHIVE = 'CATEGORY_ARCHIVE';
    public const RESTORE = 'CATEGORY_RESTORE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::ARCHIVE, self::RESTORE], true)
            && $subject instanceof ExerciseCategory;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        /** @var ExerciseCategory $category */
        $category = $subject;

        return $category->getCoach()->getId()->equals($user->getId());
    }
}
