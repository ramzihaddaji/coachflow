<?php

declare(strict_types=1);

namespace App\Member\Security;

use App\Identity\Entity\User;
use App\Member\Entity\MemberProfile;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, MemberProfile>
 */
final class MemberVoter extends Voter
{
    public const VIEW = 'MEMBER_VIEW';
    public const EDIT = 'MEMBER_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT], true)
            && $subject instanceof MemberProfile;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        /** @var MemberProfile $member */
        $member = $subject;

        return $member->getCoach()->getId()->equals($user->getId());
    }
}