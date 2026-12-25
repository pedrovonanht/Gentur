<?php

namespace App\Http\Requests\Users;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida o formulário de usuário, tanto para criar (POST) quanto para editar (PUT).
 */
class UserRequest extends FormRequest
{
    /**
     * E-mails são salvos em minúsculas, então o digitado também precisa ser.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => $this->string('email')->trim()->lower()->toString()]);
    }

    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        // Ao editar, senha em branco significa "manter a senha atual"
        $passwordRule = $this->isMethod('POST') ? 'required' : 'nullable';

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                // Usuário deletado não conta, e o próprio usuário editado pode manter o seu e-mail
                Rule::unique('users')->withoutTrashed()->ignore($this->route('user')),
            ],
            'password' => [$passwordRule, 'string', 'min:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome completo.',
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Este e-mail já está em uso.',
            'password.required' => 'Informe a senha provisória.',
            'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
        ];
    }
}
