<?php

namespace App\Security;

use App\Entity\Order;
use App\Entity\User;
use App\Enum\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Orders may be created/modified by Administrators and Sales Managers;
 * Inventory Managers and Viewers get read-only access (spec 3.D). Every
 * check also enforces organization scoping, same as ProductVoter.
 */
final class OrderVoter extends Voter
{
    public const VIEW = 'ORDER_VIEW';
    public const MANAGE = 'ORDER_MANAGE';
    public const CANCEL = 'ORDER_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::MANAGE, self::CANCEL], true) && ($subject instanceof Order || $subject === null);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }
        if ($subject instanceof Order && $subject->getOrganization()->getId() !== $user->getOrganization()->getId()) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => true,
            self::MANAGE, self::CANCEL => $user->hasRole(UserRole::ADMINISTRATOR) || $user->hasRole(UserRole::SALES_MANAGER),
            default => false,
        };
    }
}
