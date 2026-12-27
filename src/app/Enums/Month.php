<?php

namespace App\Enums;

// O valor de cada case é o número do mês, o mesmo que o Carbon devolve em ->month
enum Month: int
{
    case January = 1;
    case February = 2;
    case March = 3;
    case April = 4;
    case May = 5;
    case June = 6;
    case July = 7;
    case August = 8;
    case September = 9;
    case October = 10;
    case November = 11;
    case December = 12;

    public function label(): string
    {
        return match ($this) {
            self::January => 'Janeiro',
            self::February => 'Fevereiro',
            self::March => 'Março',
            self::April => 'Abril',
            self::May => 'Maio',
            self::June => 'Junho',
            self::July => 'Julho',
            self::August => 'Agosto',
            self::September => 'Setembro',
            self::October => 'Outubro',
            self::November => 'Novembro',
            self::December => 'Dezembro',
        };
    }

    /**
     * @return array<int, string> número do mês => nome (ex.: [1 => 'Janeiro'])
     */
    public static function names(): array
    {
        $names = [];

        foreach (self::cases() as $month) {
            $names[$month->value] = $month->label();
        }

        return $names;
    }
}
