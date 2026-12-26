<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Situação da CNH de um motorista, usada no filtro da lista.
 */
enum LicenseStatus: string
{
    use HasOptions;

    case Valid = 'valid';
    case Expired = 'expired';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'CNH válida',
            self::Expired => 'CNH vencida',
            self::None => 'Sem CNH',
        };
    }
}
