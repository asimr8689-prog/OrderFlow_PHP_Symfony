<?php

namespace App\Security;

use App\Entity\User;
use App\Enum\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Stock receipts, adjustments and transfers (spec 3.C) are restricted to
 * Administrators and Inventory Managers - Sales Managers must not be able
 * to silently inflate or deflate stock levels.
 */
final class InventoryVoter extends Voter
{
    public const MANAGE_STOCK = 'INVENTORY_MANAGE_STOCK';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::MANAGE_STOCK;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        return $user instanceof User
            && ($user->hasRole(UserRole::ADMINISTRATOR) || $user->hasRole(UserRole::INVENTORY_MANAGER));
    }
}
