<?php

namespace App\Enums;

enum VehicleType: string
{
    case Bus = 'bus';
    case Minibus = 'minibus';
    case Van = 'van';

    public function label(): string
    {
        return match ($this) {
            self::Bus => 'Ônibus Rodoviário',
            self::Minibus => 'Micro-ônibus',
            self::Van => 'Van',
        };
    }
}
