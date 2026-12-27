<?php

namespace Database\Seeders;

use App\Enums\TripCategory;
use App\Enums\TripStatus;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * 30 viagens: 3 de destaque, relativas a agora (para o sino e os filtros), e 27 espalhadas pelos meses do ano atual
 * (para o gráfico, com uma delas cancelada). O seed grava direto no banco e não passa pelo TripService, então este seeder repete as regras
 * dele: ninguém dirige sem CNH válida até a chegada e o mesmo veículo ou motorista não tem duas viagens ao mesmo tempo.
 */
class DemoTripSeeder extends Seeder
{
    /**
     * As viagens comuns: mês, dia, hora de saída (de São Paulo), duração em horas, nome, origem, destino, regra, valor
     * e, só nas que não seguem o relógio, o status escolhido à mão. O dia vai só até 28 para valer em qualquer mês.
     *
     * @var list<array{int, int, int, int, string, string, string, TripCategory, string, 9?: TripStatus}>
     */
    private const REGULAR_TRIPS = [
        [1, 9, 6, 3, 'Verão no Cassino', 'Pelotas', 'Balneário Cassino', TripCategory::Tourism, '35.00'],
        [1, 18, 7, 7, 'Praia de Torres', 'Pelotas', 'Torres', TripCategory::Tourism, '120.00'],
        [1, 27, 6, 9, 'Roteiro Florianópolis', 'Pelotas', 'Florianópolis', TripCategory::Tourism, '180.00'],
        [2, 7, 7, 6, 'Festa da Uva', 'Pelotas', 'Caxias do Sul', TripCategory::Tourism, '150.00'],
        [2, 21, 8, 3, 'Recepção dos Calouros', 'Pelotas', 'Porto Alegre', TripCategory::College, '60.00'],
        [3, 6, 6, 6, 'Serra Gaúcha', 'Pelotas', 'Gramado', TripCategory::Tourism, '160.00'],
        [3, 20, 7, 5, 'Aula de Campo Geologia', 'Pelotas', 'Santa Maria', TripCategory::College, '70.00'],
        [4, 3, 6, 6, 'ChocoFest', 'Pelotas', 'Gramado', TripCategory::Tourism, '160.00'],
        [4, 17, 7, 3, 'Visita Técnica Porto de Rio Grande', 'Pelotas', 'Rio Grande', TripCategory::College, '25.00'],
        [5, 8, 7, 7, 'Tour dos Vinhos', 'Pelotas', 'Bento Gonçalves', TripCategory::Tourism, '150.00', TripStatus::Cancelled],
        [5, 22, 7, 3, 'Congresso de Enfermagem', 'Pelotas', 'Porto Alegre', TripCategory::College, '60.00'],
        [6, 5, 8, 3, 'Fenadoce', 'Bagé', 'Pelotas', TripCategory::Tourism, '50.00'],
        [6, 19, 6, 9, 'Intercâmbio Cultural', 'Pelotas', 'Montevidéu', TripCategory::Tourism, '220.00'],
        [7, 4, 6, 6, 'Férias de Inverno na Serra', 'Pelotas', 'Canela', TripCategory::Tourism, '170.00'],
        [7, 18, 5, 10, 'Neve em São Joaquim', 'Pelotas', 'São Joaquim', TripCategory::Tourism, '230.00'],
        [7, 25, 8, 2, 'Mostra de Cursos', 'Pelotas', 'Rio Grande', TripCategory::College, '25.00'],
        [8, 8, 7, 4, 'Expointer', 'Pelotas', 'Esteio', TripCategory::Tourism, '70.00'],
        [8, 22, 6, 5, 'Encontro de Estudantes', 'Pelotas', 'Santa Maria', TripCategory::College, '70.00'],
        [9, 12, 7, 3, 'Semana Farroupilha', 'Pelotas', 'Porto Alegre', TripCategory::Tourism, '80.00'],
        [9, 26, 8, 3, 'Jornada de Agronomia', 'Pelotas', 'Bagé', TripCategory::College, '45.00'],
        [10, 3, 7, 5, 'Oktoberfest', 'Pelotas', 'Santa Cruz do Sul', TripCategory::Tourism, '130.00'],
        [10, 24, 7, 3, 'Congresso de Engenharia', 'Pelotas', 'Porto Alegre', TripCategory::College, '60.00'],
        [11, 7, 5, 11, 'Festival de Dança', 'Pelotas', 'Joinville', TripCategory::Tourism, '190.00'],
        [11, 14, 7, 3, 'Feira do Livro', 'Pelotas', 'Porto Alegre', TripCategory::Tourism, '60.00'],
        [11, 21, 7, 3, 'Aula de Campo Biologia', 'Pelotas', 'Santa Vitória do Palmar', TripCategory::College, '40.00'],
        [12, 5, 6, 6, 'Natal Luz', 'Pelotas', 'Gramado', TripCategory::Tourism, '170.00'],
        [12, 12, 7, 3, 'Formatura de Direito', 'Pelotas', 'Porto Alegre', TripCategory::College, '60.00'],
    ];

    /**
     * As viagens já combinadas, para o próximo veículo e motorista escolhidos não baterem com elas.
     *
     * @var list<array{vehicle_id: int, driver_id: int, departure_at: CarbonImmutable, arrival_at: CarbonImmutable}>
     */
    private array $schedule = [];

    /** @var Collection<int, Vehicle> */
    private Collection $vehicles;

    /** @var Collection<int, Driver> */
    private Collection $drivers;

    private string $timezone;

    public function run(): void
    {
        $this->vehicles = Vehicle::query()->orderBy('prefix')->get();
        $this->drivers = Driver::query()->orderBy('id')->get();
        $this->timezone = config()->string('app.local_timezone');

        // Os destaques entram primeiro: são eles que têm hora marcada em relação a agora
        $this->createHighlightTrips();
        $this->createRegularTrips();
    }

    private function createHighlightTrips(): void
    {
        // Sem segundos, para o formulário de edição (que só tem horas e minutos) mostrar o mesmo horário
        $now = CarbonImmutable::now()->startOfMinute();
        $today = CarbonImmutable::now($this->timezone)->startOfDay();

        // Em andamento agora: saiu há 2 horas e chega daqui a 4
        $this->createTrip(
            'Aula de Campo UFPel',
            'Pelotas',
            'Porto Alegre',
            $now->subHours(2),
            $now->addHours(4),
            TripCategory::College,
            '60.00',
        );

        // Sai em 5 horas: entra no aviso "Viagem saindo em breve"
        $this->createTrip(
            'Excursão Serra Gaúcha',
            'Pelotas',
            'Gramado',
            $now->addHours(5),
            $now->addHours(11),
            TripCategory::Tourism,
            '160.00',
        );

        // Chega depois do vencimento da CNH do motorista: entra no aviso "CNH vencida na viagem".
        // O motorista é forçado porque o sistema real não deixaria cadastrar esta viagem.
        $driver = $this->drivers->firstOrFail('name', DemoDriverSeeder::LICENSE_EXPIRING_SOON);

        $this->createTrip(
            'Excursão Vale dos Vinhedos',
            'Pelotas',
            'Bento Gonçalves',
            $today->addDays(20)->setTime(8, 0),
            $today->addDays(20)->setTime(18, 0),
            TripCategory::Tourism,
            '150.00',
            driver: $driver,
        );
    }

    private function createRegularTrips(): void
    {
        $year = CarbonImmutable::now($this->timezone)->year;

        foreach (self::REGULAR_TRIPS as $trip) {
            [$month, $day, $hour, $duration, $name, $origin, $destination, $category, $ticketPrice] = $trip;
            $departureAt = CarbonImmutable::now($this->timezone)->setDate($year, $month, $day)->setTime($hour, 0);

            $this->createTrip(
                $name,
                $origin,
                $destination,
                $departureAt,
                $departureAt->addHours($duration),
                $category,
                $ticketPrice,
                $trip[9] ?? null,
            );
        }
    }

    /**
     * Cria a viagem com o primeiro veículo e motorista livres no período, a menos que o motorista seja forçado.
     * A escolha começa em pontos diferentes a cada viagem, para o uso se espalhar entre todos.
     */
    private function createTrip(
        string $name,
        string $origin,
        string $destination,
        CarbonImmutable $departureAt,
        CarbonImmutable $arrivalAt,
        TripCategory $category,
        string $ticketPrice,
        ?TripStatus $status = null,
        ?Driver $driver = null,
    ): void {
        $turn = count($this->schedule);

        $vehicle = $this->firstFreeVehicle($turn, $departureAt, $arrivalAt);
        $driver ??= $this->firstFreeDriver($turn, $departureAt, $arrivalAt);

        // As datas vão em UTC, como o banco guarda
        Trip::factory()->create([
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'name' => $name,
            'origin' => $origin,
            'destination' => $destination,
            'departure_at' => $departureAt->utc(),
            'arrival_at' => $arrivalAt->utc(),
            'status' => $status,
            'category' => $category,
            'ticket_price' => $ticketPrice,
        ]);

        $this->schedule[] = [
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'departure_at' => $departureAt,
            'arrival_at' => $arrivalAt,
        ];
    }

    private function firstFreeVehicle(int $turn, CarbonImmutable $departureAt, CarbonImmutable $arrivalAt): Vehicle
    {
        for ($attempt = 0; $attempt < $this->vehicles->count(); $attempt++) {
            $vehicle = $this->vehicles->values()->get(($turn + $attempt) % $this->vehicles->count());

            if ($vehicle !== null && ! $this->isBusy('vehicle_id', $vehicle->id, $departureAt, $arrivalAt)) {
                return $vehicle;
            }
        }

        throw new RuntimeException("Nenhum veículo livre entre {$departureAt} e {$arrivalAt}.");
    }

    /**
     * Só quem pode dirigir a viagem: tem CNH D ou E (todos os veículos levam mais de 8 pessoas)
     * e a CNH vale até o dia da chegada. Por isso o motorista sem CNH e o de CNH vencida só aparecem
     * onde o sistema real deixaria, e o de CNH vencida só em viagens antigas.
     */
    private function firstFreeDriver(int $turn, CarbonImmutable $departureAt, CarbonImmutable $arrivalAt): Driver
    {
        $arrivalDay = $arrivalAt->setTimezone($this->timezone)->toDateString();

        $eligibleDrivers = $this->drivers
            ->filter(fn (Driver $driver): bool => $driver->has_license
                && $driver->license_category?->allowsMoreThanEightPassengers() === true
                && $driver->license_expires_at?->toDateString() >= $arrivalDay)
            ->values();

        for ($attempt = 0; $attempt < $eligibleDrivers->count(); $attempt++) {
            $driver = $eligibleDrivers->get(($turn + $attempt) % $eligibleDrivers->count());

            if ($driver !== null && ! $this->isBusy('driver_id', $driver->id, $departureAt, $arrivalAt)) {
                return $driver;
            }
        }

        throw new RuntimeException("Nenhum motorista livre e com CNH válida entre {$departureAt} e {$arrivalAt}.");
    }

    /**
     * Mesma regra de TripService::overlappingTrips: quem só encosta (uma chega quando a outra sai) não conflita.
     * Aqui a viagem cancelada também conta como ocupada, o que só deixa a agenda mais folgada.
     *
     * @param  'vehicle_id'|'driver_id'  $column
     */
    private function isBusy(string $column, int $id, CarbonImmutable $departureAt, CarbonImmutable $arrivalAt): bool
    {
        foreach ($this->schedule as $trip) {
            $overlaps = $trip['departure_at']->lessThan($arrivalAt) && $trip['arrival_at']->greaterThan($departureAt);

            if ($trip[$column] === $id && $overlaps) {
                return true;
            }
        }

        return false;
    }
}
