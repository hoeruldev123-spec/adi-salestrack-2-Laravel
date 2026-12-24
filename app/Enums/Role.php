<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'ADMIN';
    case SALES = 'SALES';
    case SALES_MANAGER = 'SALES_MANAGER';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin',
            self::SALES => 'Sales',
            self::SALES_MANAGER => 'Manager Sales',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
