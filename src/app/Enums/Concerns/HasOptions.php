<?php

namespace App\Enums\Concerns;

/**
 * Para enums com label(): entrega as opções prontas para filtros e listas de escolha.
 */
trait HasOptions
{
    /**
     * @return array<int|string, string> valor => rótulo (ex.: ['bus' => 'Ônibus Rodoviário'])
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
