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
}
