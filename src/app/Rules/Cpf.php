<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Confere se o CPF existe: 11 números, não todos iguais, com os dois dígitos verificadores corretos.
 * Espera o CPF sem máscara (o DriverRequest tira a máscara antes de validar).
 */
class Cpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->isValid($value)) {
            $fail('Informe um CPF válido.');
        }
    }

    private function isValid(string $cpf): bool
    {
        $hasElevenDigits = preg_match('/^[0-9]{11}$/', $cpf) === 1;

        if (! $hasElevenDigits) {
            return false;
        }

        // 111.111.111-11 passa na conta dos dígitos, mas não é um CPF real
        $allDigitsAreEqual = preg_match('/^([0-9])\1{10}$/', $cpf) === 1;

        if ($allDigitsAreEqual) {
            return false;
        }

        $firstCheckDigit = $this->checkDigit($cpf, 9);
        $secondCheckDigit = $this->checkDigit($cpf, 10);

        return $firstCheckDigit === (int) $cpf[9] && $secondCheckDigit === (int) $cpf[10];
    }

    /**
     * Calcula o dígito verificador a partir dos primeiros $digitCount números do CPF.
     * Cada número é multiplicado por um peso que começa em $digitCount + 1 e diminui de 1 em 1.
     */
    private function checkDigit(string $cpf, int $digitCount): int
    {
        $sum = 0;

        for ($position = 0; $position < $digitCount; $position++) {
            $weight = $digitCount + 1 - $position;
            $sum += (int) $cpf[$position] * $weight;
        }

        $remainder = ($sum * 10) % 11;

        // Resto 10 vale 0
        return $remainder === 10 ? 0 : $remainder;
    }
}
