<?php

namespace App\Security;

use App\Entity\Product;
use App\Entity\User;
use App\Enum\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Only Administrators and Inventory Managers may create/modify the product
 * catalog (spec 3.B); Sales Managers and Viewers get read-only access,
 * enforced here rather than scattered across controllers.
 */
final class ProductVoter extends Voter
{
    public const VIEW = 'PRODUCT_VIEW';
    public const MANAGE = 'PRODUCT_MANAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::MANAGE], true) && ($subject instanceof Product || $subject === null);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if ($subject instanceof Product && $subject->getOrganization()->getId() !== $user->getOrganization()->getId()) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => true, // any authenticated organization member
            self::MANAGE => $user->hasRole(UserRole::ADMINISTRATOR) || $user->hasRole(UserRole::INVENTORY_MANAGER),
            default => false,
        };
    }
}
