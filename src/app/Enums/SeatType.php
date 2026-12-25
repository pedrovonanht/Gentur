<?php

namespace App\Enums;

enum SeatType: string
{
    case Conventional = 'conventional';
    case Executive = 'executive';
    case SemiSleeper = 'semi_sleeper';
    case Sleeper = 'sleeper';

    public function label(): string
    {
        return match ($this) {
            self::Conventional => 'Convencional',
            self::Executive => 'Executivo',
            self::SemiSleeper => 'Semi-Leito',
            self::Sleeper => 'Leito',
        };
    }
}
