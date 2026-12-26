<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Categorias da CNH aceitas no cadastro de motoristas.
 */
enum LicenseCategory: string
{
    use HasOptions;

    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';
    case E = 'E';
    case AB = 'AB';
    case AC = 'AC';
    case AD = 'AD';
    case AE = 'AE';

    public function label(): string
    {
        return $this->value;
    }

    /**
     * A categoria A é só de moto: não serve para nenhum veículo de passageiros.
     */
    public function isMotorcycleOnly(): bool
    {
        return $this === self::A;
    }

    /**
     * Quem leva mais de 8 passageiros precisa de D ou E (sozinhos ou junto com A: AD e AE).
     */
    public function allowsMoreThanEightPassengers(): bool
    {
        return in_array($this, [self::D, self::E, self::AD, self::AE], true);
    }
}
