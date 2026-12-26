<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum VehicleType: string
{
    use HasOptions;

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
