<?php

namespace App\Http\Requests\Trips;

use App\Enums\TripCategory;
use App\Enums\TripStatus;
use App\Models\Driver;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Valida o formulário de viagem, tanto para criar (POST) quanto para editar (PUT).
 * O status só existe na edição: ao criar, a viagem começa com o status automático.
 * As regras de negócio (CNH, agenda do veículo e do motorista) ficam no TripService.
 */
class TripRequest extends FormRequest
{
    private const DATE_TIME_FIELDS = ['departure_date', 'departure_time', 'arrival_date', 'arrival_time'];

    /**
     * O valor da passagem vem no formato brasileiro (1.234,56) e precisa virar número (1234.56).
     * Sem vírgula, o texto fica como foi digitado e a validação decide se é um número.
     */
    protected function prepareForValidation(): void
    {
        $ticketPrice = $this->input('ticket_price');

        if (! is_string($ticketPrice)) {
            return;
        }

        $this->merge(['ticket_price' => $this->brazilianAmountToNumber($ticketPrice)]);
    }

    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'departure_date' => ['required', 'date_format:Y-m-d'],
            'departure_time' => ['required', 'date_format:H:i'],
            'arrival_date' => ['required', 'date_format:Y-m-d'],
            'arrival_time' => ['required', 'date_format:H:i'],
            'origin' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(TripCategory::class)],
            // O "integer" vem antes do "exists" para um texto como "abc" não chegar ao banco
            'vehicle_id' => ['bail', 'required', 'integer', Rule::exists(Vehicle::class, 'id')],
            'driver_id' => ['bail', 'required', 'integer', Rule::exists(Driver::class, 'id')],
            'ticket_price' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
        ];

        if ($this->isEditing()) {
            // Status vazio = automático
            $rules['status'] = ['nullable', Rule::enum(TripStatus::class)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $invalidTicketPrice = 'Informe um valor de passagem válido.';

        return [
            'name.required' => 'Informe o nome da viagem.',
            'name.max' => 'O nome da viagem deve ter no máximo 255 caracteres.',
            'departure_date.required' => 'Informe a data de saída.',
            'departure_date.date_format' => 'Informe uma data de saída válida.',
            'departure_time.required' => 'Informe o horário de saída.',
            'departure_time.date_format' => 'Informe um horário de saída válido.',
            'arrival_date.required' => 'Informe a data de chegada.',
            'arrival_date.date_format' => 'Informe uma data de chegada válida.',
            'arrival_time.required' => 'Informe a previsão de chegada.',
            'arrival_time.date_format' => 'Informe uma previsão de chegada válida.',
            'origin.required' => 'Informe a origem.',
            'origin.max' => 'A origem deve ter no máximo 255 caracteres.',
            'destination.required' => 'Informe o destino.',
            'destination.max' => 'O destino deve ter no máximo 255 caracteres.',
            'category.required' => 'Escolha a regra.',
            'category.enum' => 'Escolha uma regra da lista.',
            'vehicle_id.required' => 'Escolha o veículo.',
            'vehicle_id.integer' => 'Escolha um veículo da lista.',
            'vehicle_id.exists' => 'Escolha um veículo da lista.',
            'driver_id.required' => 'Escolha o motorista.',
            'driver_id.integer' => 'Escolha um motorista da lista.',
            'driver_id.exists' => 'Escolha um motorista da lista.',
            'ticket_price.numeric' => $invalidTicketPrice,
            'ticket_price.gt' => $invalidTicketPrice,
            'ticket_price.max' => $invalidTicketPrice,
            'status.enum' => 'Escolha um status da lista.',
        ];
    }

    /**
     * Roda depois das regras acima: a chegada precisa ser depois da saída.
     * Só compara quando data e horário estão bem escritos; senão, o erro de formato já explica o problema.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(self::DATE_TIME_FIELDS)) {
                    return;
                }

                if ($this->arrivalAt()->lessThanOrEqualTo($this->departureAt())) {
                    $validator->errors()->add('arrival_date', 'A chegada deve ser depois da saída.');
                }
            },
        ];
    }

    /**
     * Os dados prontos para salvar: data e horário viram os instantes departure_at e arrival_at.
     *
     * @return array<string, mixed>
     */
    public function tripData(): array
    {
        $tripData = $this->safe()->except(self::DATE_TIME_FIELDS);

        $tripData['departure_at'] = $this->departureAt();
        $tripData['arrival_at'] = $this->arrivalAt();

        return $tripData;
    }

    /**
     * O instante da saída. O administrador digita no horário de São Paulo; o banco guarda em UTC.
     */
    public function departureAt(): CarbonImmutable
    {
        return $this->instantInLocalTimezone('departure_date', 'departure_time');
    }

    public function arrivalAt(): CarbonImmutable
    {
        return $this->instantInLocalTimezone('arrival_date', 'arrival_time');
    }

    private function isEditing(): bool
    {
        return $this->route('trip') !== null;
    }

    private function instantInLocalTimezone(string $dateField, string $timeField): CarbonImmutable
    {
        $date = $this->string($dateField)->toString();
        $time = $this->string($timeField)->toString();

        return CarbonImmutable::parse("{$date} {$time}", config()->string('app.local_timezone'))->utc();
    }

    private function brazilianAmountToNumber(string $amount): string
    {
        $amountWithoutSpaces = Str::of($amount)->replace(['R$', ' '], '');

        if (! $amountWithoutSpaces->contains(',')) {
            return $amountWithoutSpaces->toString();
        }

        // O ponto separa os milhares e a vírgula separa os centavos
        return $amountWithoutSpaces->replace('.', '')->replace(',', '.')->toString();
    }
}
