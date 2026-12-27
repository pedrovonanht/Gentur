<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

// A ordem dos cases é a ordem do select de status da edição e dos cards das estatísticas
enum TripStatus: string
{
    use HasOptions;

    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendada',
            self::InProgress => 'Em andamento',
            self::Completed => 'Concluída',
            self::Cancelled => 'Cancelada',
        };
    }

    // O nome no plural, para contar viagens (ex.: "Concluídas")
    public function pluralLabel(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendadas',
            self::InProgress => 'Em andamento',
            self::Completed => 'Concluídas',
            self::Cancelled => 'Canceladas',
        };
    }
}
