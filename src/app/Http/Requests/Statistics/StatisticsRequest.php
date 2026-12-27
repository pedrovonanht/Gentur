<?php

namespace App\Http\Requests\Statistics;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Lê o ano escolhido na tela de estatísticas (query string).
 * Não rejeita nada: valor que não é um ano (ex.: ?year=abc) vira o ano atual de São Paulo.
 */
class StatisticsRequest extends FormRequest
{
    /**
     * @return array<string, never>
     */
    public function rules(): array
    {
        return [];
    }

    public function year(): int
    {
        $typedYear = $this->string('year')->toString();

        // Só quatro dígitos, sem zero à esquerda, valem como ano (ex.: 2026): o Postgres não tem o ano 0
        if (preg_match('/^[1-9]\d{3}$/', $typedYear) === 1) {
            return (int) $typedYear;
        }

        return CarbonImmutable::now(config()->string('app.local_timezone'))->year;
    }
}
