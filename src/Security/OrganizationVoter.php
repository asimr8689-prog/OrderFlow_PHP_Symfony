<?php

namespace App\Security;

use App\Entity\Organization;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Organization-level access control (spec 3.A): a user may only act on
 * entities that belong to their own organization, regardless of role.
 */
final class OrganizationVoter extends Voter
{
    public const VIEW = 'ORG_VIEW';
    public const EDIT = 'ORG_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT], true) && $subject instanceof Organization;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || !$subject instanceof Organization) {
            return false;
        }

        return $user->getOrganization()->getId() === $subject->getId();
    }
}
