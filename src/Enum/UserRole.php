<?php

namespace App\Enum;

enum UserRole: string
{
    case ADMINISTRATOR = 'ROLE_ADMINISTRATOR';
    case INVENTORY_MANAGER = 'ROLE_INVENTORY_MANAGER';
    case SALES_MANAGER = 'ROLE_SALES_MANAGER';
    case VIEWER = 'ROLE_VIEWER';

    public function label(): string
    {
        return match ($this) {
            self::ADMINISTRATOR => 'Administrator',
            self::INVENTORY_MANAGER => 'Inventory Manager',
            self::SALES_MANAGER => 'Sales Manager',
            self::VIEWER => 'Viewer',
        };
    }
}
