<?php

namespace App\Http\Requests\Drivers;

use App\Enums\BrazilianState;
use App\Enums\LicenseCategory;
use App\Http\Requests\Drivers\Concerns\HasDriverPhoto;
use App\Rules\Cpf;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida o formulário de motorista, tanto para criar (POST) quanto para editar (PUT).
 */
class DriverRequest extends FormRequest
{
    use HasDriverPhoto;

    private const MINIMUM_AGE = 18;

    /**
     * CPF, CEP e telefone são salvos só com números, então os digitados também precisam ser.
     * Sem CNH, os três campos dela são esvaziados: o que estava digitado neles é ignorado.
     * O has_license segue como '1' ou '0', do jeito que o formulário envia, para a tela reabrir igual em caso de erro.
     */
    protected function prepareForValidation(): void
    {
        $hasLicense = $this->boolean('has_license');

        $this->merge([
            'cpf' => $this->onlyDigits('cpf'),
            'zip_code' => $this->onlyDigits('zip_code'),
            'phone' => $this->onlyDigits('phone'),
            'has_license' => $hasLicense ? '1' : '0',
        ]);

        if (! $hasLicense) {
            $this->merge([
                'license_category' => null,
                'license_number' => null,
                'license_expires_at' => null,
            ]);
        }
    }

    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        // Ao editar, o próprio motorista pode manter o seu CPF, a sua matrícula e o número da sua CNH
        $driver = $this->route('driver');

        // Os dados da CNH só são exigidos de quem tem CNH
        $licenseRule = $this->boolean('has_license') ? 'required' : 'nullable';

        return [
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before_or_equal:'.$this->latestBirthDate()],
            'registration_number' => ['required', 'string', 'max:20', Rule::unique('drivers')->ignore($driver)],
            'cpf' => ['required', new Cpf, Rule::unique('drivers')->ignore($driver)],
            'rg' => ['required', 'string', 'max:20'],
            'zip_code' => ['required', 'digits:8'],
            'street' => ['required', 'string', 'max:255'],
            'number' => ['required', 'string', 'max:10'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', Rule::enum(BrazilianState::class)],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'digits_between:10,11'],
            'has_license' => ['boolean'],
            'license_category' => [$licenseRule, Rule::enum(LicenseCategory::class)],
            'license_number' => [$licenseRule, 'digits:11', Rule::unique('drivers')->ignore($driver)],
            // A CNH vencida é aceita de propósito: quem escolhe o motorista de uma viagem é que confere a validade
            'license_expires_at' => [$licenseRule, 'date'],
            'photo' => ['nullable', ...$this->photoFormatRules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome completo.',
            'name.max' => 'O nome completo deve ter no máximo 255 caracteres.',
            'birth_date.required' => 'Informe a data de nascimento.',
            'birth_date.date' => 'Informe uma data de nascimento válida.',
            'birth_date.before_or_equal' => 'O motorista deve ter pelo menos '.self::MINIMUM_AGE.' anos.',
            'registration_number.required' => 'Informe a matrícula.',
            'registration_number.max' => 'A matrícula deve ter no máximo 20 caracteres.',
            'registration_number.unique' => 'Esta matrícula já está em uso.',
            'cpf.required' => 'Informe o CPF.',
            'cpf.unique' => 'Este CPF já está em uso.',
            'rg.required' => 'Informe o RG.',
            'rg.max' => 'O RG deve ter no máximo 20 caracteres.',
            'zip_code.required' => 'Informe o CEP.',
            'zip_code.digits' => 'Informe um CEP válido, com 8 números.',
            'street.required' => 'Informe o logradouro.',
            'street.max' => 'O logradouro deve ter no máximo 255 caracteres.',
            'number.required' => 'Informe o número.',
            'number.max' => 'O número deve ter no máximo 10 caracteres.',
            'city.required' => 'Informe a cidade.',
            'city.max' => 'A cidade deve ter no máximo 255 caracteres.',
            'state.required' => 'Escolha o estado.',
            'state.enum' => 'Escolha um estado da lista.',
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter no máximo 255 caracteres.',
            'phone.required' => 'Informe o telefone.',
            'phone.digits_between' => 'Informe um telefone válido, com DDD.',
            'license_category.required' => 'Escolha a categoria da CNH.',
            'license_category.enum' => 'Escolha uma categoria da lista.',
            'license_number.required' => 'Informe o número da CNH.',
            'license_number.digits' => 'O número da CNH deve ter 11 números.',
            'license_number.unique' => 'Este número de CNH já está em uso.',
            'license_expires_at.required' => 'Informe a validade da CNH.',
            'license_expires_at.date' => 'Informe uma data de validade válida.',
            ...$this->photoMessages(),
        ];
    }

    /**
     * Quem nasceu nesta data ou antes já tem a idade mínima.
     */
    private function latestBirthDate(): string
    {
        return now()->subYears(self::MINIMUM_AGE)->toDateString();
    }

    /**
     * O campo digitado sem nenhum caractere que não seja número (ex.: 529.982.247-25 vira 52998224725).
     */
    private function onlyDigits(string $field): string
    {
        $typedValue = $this->string($field)->toString();

        return preg_replace('/[^0-9]/', '', $typedValue) ?? '';
    }
}
