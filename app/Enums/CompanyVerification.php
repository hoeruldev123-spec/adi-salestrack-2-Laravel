<?php

namespace App\Enums;

enum CompanyVerification: string
{
    case VERIFIED = 'VERIFIED';
    case UNVERIFIED = 'UNVERIFIED';

    public function label(): string
    {
        return match ($this) {
            self::VERIFIED => 'Terverifikasi',
            self::UNVERIFIED => 'Prospek (belum diverifikasi)',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
