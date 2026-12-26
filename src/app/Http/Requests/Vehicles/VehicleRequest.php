<?php

namespace App\Http\Requests\Vehicles;

use App\Enums\Amenity;
use App\Enums\SeatType;
use App\Enums\VehicleType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Valida o formulário de veículo, tanto para criar (POST) quanto para editar (PUT).
 */
class VehicleRequest extends FormRequest
{
    private const FIRST_VALID_YEAR = 1950;

    /**
     * A placa é salva em maiúsculas e sem hífen, então a digitada também precisa ser.
     * O navegador não envia "amenities" quando nenhuma comodidade está marcada: sem o campo, vira lista vazia.
     */
    protected function prepareForValidation(): void
    {
        $plate = Str::of($this->string('plate')->toString())
            ->upper()
            ->replace(['-', ' '], '')
            ->toString();

        $this->merge([
            'plate' => $plate,
            'amenities' => $this->input('amenities') ?? [],
        ]);
    }

    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        // Ao editar, o próprio veículo pode manter o seu prefixo e a sua placa
        $vehicle = $this->route('vehicle');

        return [
            'prefix' => ['required', 'string', 'max:20', Rule::unique('vehicles')->ignore($vehicle)],
            'name' => ['required', 'string', 'max:255'],
            // Placa antiga (ABC1234) ou Mercosul (ABC1D23)
            'plate' => ['required', 'regex:/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/', Rule::unique('vehicles')->ignore($vehicle)],
            'model' => ['required', 'string', 'max:255'],
            'chassis' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1'],
            'type' => ['required', Rule::enum(VehicleType::class)],
            'seat_type' => ['required', Rule::enum(SeatType::class)],
            'year' => ['required', 'integer', 'between:'.self::FIRST_VALID_YEAR.','.$this->lastValidYear()],
            'amenities' => ['array'],
            'amenities.*' => [Rule::enum(Amenity::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $firstValidYear = self::FIRST_VALID_YEAR;
        $lastValidYear = $this->lastValidYear();

        return [
            'prefix.required' => 'Informe o prefixo.',
            'prefix.max' => 'O prefixo deve ter no máximo 20 caracteres.',
            'prefix.unique' => 'Este prefixo já está em uso.',
            'name.required' => 'Informe o nome de identificação.',
            'name.max' => 'O nome de identificação deve ter no máximo 255 caracteres.',
            'plate.required' => 'Informe a placa.',
            'plate.regex' => 'Informe uma placa válida, como ABC-1234 ou ABC1D23.',
            'plate.unique' => 'Esta placa já está em uso.',
            'model.required' => 'Informe o modelo.',
            'model.max' => 'O modelo deve ter no máximo 255 caracteres.',
            'chassis.required' => 'Informe o chassi.',
            'chassis.max' => 'O chassi deve ter no máximo 255 caracteres.',
            'capacity.required' => 'Informe a capacidade.',
            'capacity.integer' => 'A capacidade deve ser um número inteiro maior que zero.',
            'capacity.min' => 'A capacidade deve ser um número inteiro maior que zero.',
            'type.required' => 'Escolha o tipo de veículo.',
            'type.enum' => 'Escolha um tipo de veículo da lista.',
            'seat_type.required' => 'Escolha a bancada.',
            'seat_type.enum' => 'Escolha uma bancada da lista.',
            'year.required' => 'Informe o ano.',
            'year.integer' => "Informe um ano entre {$firstValidYear} e {$lastValidYear}.",
            'year.between' => "Informe um ano entre {$firstValidYear} e {$lastValidYear}.",
            'amenities.array' => 'Escolha comodidades da lista.',
            'amenities.*.enum' => 'Escolha comodidades da lista.',
        ];
    }

    /**
     * Aceita veículos do próximo ano, porque as concessionárias já vendem o modelo do ano seguinte.
     */
    private function lastValidYear(): int
    {
        return now()->year + 1;
    }
}
