<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * A "Regra" da viagem no design.
 */
enum TripCategory: string
{
    use HasOptions;

    case Tourism = 'tourism';
    case College = 'college';

    public function label(): string
    {
        return match ($this) {
            self::Tourism => 'Turismo',
            self::College => 'Faculdade',
        };
    }
}
