<?php

namespace App\Http\Requests\Drivers;

use App\Http\Requests\Drivers\Concerns\HasDriverPhoto;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida o formulário que troca só a foto do motorista (PATCH).
 */
class DriverPhotoRequest extends FormRequest
{
    use HasDriverPhoto;

    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            'photo' => ['required', ...$this->photoFormatRules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Escolha uma foto.',
            ...$this->photoMessages(),
        ];
    }
}
