<?php

use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Notifications\Notification;
use App\Services\Notifications\NotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patch;
use function Pest\Laravel\post;

/*
 * Testes de Feature sobem a aplicação Laravel (TestCase) e recriam o banco a cada teste.
 * Testes de Unit ficam sem o framework, para rodarem rápido.
 * O TestCase desliga o @vite (ver tests/TestCase.php).
 */
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Submits the login form, the way a browser would.
 *
 * @return TestResponse<Response>
 */
function attemptLogin(string $email, string $password): TestResponse
{
    return post('/login', ['email' => $email, 'password' => $password]);
}

/**
 * Creates a user who already replaced the temporary password, already logged in.
 * This is the regular administrator: free to use every page of the system.
 */
function signIn(): User
{
    $user = User::factory()->passwordChanged()->create();

    actingAs($user);

    return $user;
}

/**
 * Creates a user still on the temporary password, already logged in.
 * The system only lets them reach the first-access page.
 */
function signInWithTemporaryPassword(): User
{
    $user = User::factory()->create(['password' => 'temporary-pass']);

    actingAs($user);

    return $user;
}

/**
 * Submits the first-access form, the way a browser would.
 * Without a confirmation, it repeats the password (the typed-it-twice case).
 *
 * @return TestResponse<Response>
 */
function submitNewPassword(string $password, ?string $confirmation = null): TestResponse
{
    return patch('/first-access', [
        'password' => $password,
        'password_confirmation' => $confirmation ?? $password,
    ]);
}

/**
 * Valid data for the user form: each test overrides only the field it is about.
 *
 * @param  array<string, string|null>  $overrides
 * @return array<string, string|null>
 */
function userFormData(array $overrides = []): array
{
    return array_merge([
        'name' => 'João Silva',
        'email' => 'joao@example.com',
        'password' => 'temporary-pass',
    ], $overrides);
}

/**
 * Valid data for the vehicle form: each test overrides only the field it is about.
 * The amenities are the checked boxes, sent as a list.
 *
 * @param  array<string, string|list<string>|null>  $overrides
 * @return array<string, string|list<string>|null>
 */
function vehicleFormData(array $overrides = []): array
{
    return array_merge([
        'prefix' => '202',
        'name' => 'Ônibus Trucado 125',
        'plate' => 'IVS-2622',
        'model' => 'MarcoPolo',
        'chassis' => 'Scania',
        'capacity' => '45',
        'type' => 'bus',
        'seat_type' => 'semi_sleeper',
        'year' => '2006',
        'amenities' => ['internet', 'wc'],
    ], $overrides);
}

/**
 * Valid data for the driver form: each test overrides only the field it is about.
 * Dates come as the browser sends them (YYYY-MM-DD); CPF, ZIP code and phone come with the mask.
 * The license fields only matter while has_license is '1'.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function driverFormData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Carlos Roberto',
        'birth_date' => '1990-05-20',
        'registration_number' => '123456',
        'cpf' => '529.982.247-25',
        'rg' => '2130204437',
        'zip_code' => '96010-000',
        'street' => 'Rua Major Cícero de Goes Monteiro',
        'number' => '1056',
        'city' => 'Pelotas',
        'state' => 'RS',
        'email' => 'carlos.r@example.com',
        'phone' => '(53) 99999-8888',
        'has_license' => '1',
        'license_category' => 'D',
        'license_number' => '12345678901',
        'license_expires_at' => '2030-12-31',
    ], $overrides);
}

/**
 * The instant of a date and time typed in São Paulo, the way administrators type them.
 * Use it to create trips with tripBetween() and to freeze the clock with travelTo().
 */
function saoPauloTime(string $wallClockTime): CarbonImmutable
{
    return CarbonImmutable::parse($wallClockTime, 'America/Sao_Paulo')->utc();
}

/**
 * Valid data for the trip form: each test overrides only the field it is about.
 * Dates and times come as the browser sends them (YYYY-MM-DD and HH:MM), in São Paulo time.
 * The status is not here: only the edit page has it.
 *
 * @param  array<string, string|null>  $overrides
 * @return array<string, string|null>
 */
function tripFormData(Vehicle $vehicle, Driver $driver, array $overrides = []): array
{
    return array_merge([
        'name' => 'ChocoFest',
        'departure_date' => '2027-03-30',
        'departure_time' => '15:00',
        'arrival_date' => '2027-03-30',
        'arrival_time' => '22:00',
        'origin' => 'Pelotas',
        'destination' => 'Gramado',
        'category' => 'tourism',
        'vehicle_id' => (string) $vehicle->id,
        'driver_id' => (string) $driver->id,
        'ticket_price' => '40,00',
    ], $overrides);
}

/**
 * The bus "202 - Ônibus Trucado 125", with 45 seats unless the test says otherwise.
 * The factory draws the type and the capacity, which the trip rules depend on.
 * A test with two vehicles gives each one its own prefix, because the prefix is unique.
 */
function bus(int $capacity = 45, string $prefix = '202'): Vehicle
{
    return Vehicle::factory()->create([
        'prefix' => $prefix,
        'name' => 'Ônibus Trucado 125',
        'type' => 'bus',
        'capacity' => $capacity,
    ]);
}

/**
 * A van, with 8 seats unless the test says otherwise.
 */
function van(int $capacity = 8, string $prefix = '303'): Vehicle
{
    return Vehicle::factory()->create([
        'prefix' => $prefix,
        'name' => 'Van Executiva',
        'type' => 'van',
        'capacity' => $capacity,
    ]);
}

/**
 * A driver with a license valid for the trips of the tests (they are all in 2027).
 * The factory draws the category, which the trip rules depend on.
 */
function licensedDriver(string $category = 'D', string $expiresAt = '2030-12-31', string $name = 'Carlos Roberto'): Driver
{
    return Driver::factory()->create([
        'name' => $name,
        'license_category' => $category,
        'license_expires_at' => $expiresAt,
    ]);
}

/**
 * Creates a trip that leaves and arrives at the given São Paulo times, e.g. tripBetween('2027-03-30 15:00', '2027-03-30 22:00').
 *
 * @param  array<string, mixed>  $attributes
 */
function tripBetween(string $departure, string $arrival, array $attributes = []): Trip
{
    return Trip::factory()->create(array_merge([
        'departure_at' => saoPauloTime($departure),
        'arrival_at' => saoPauloTime($arrival),
    ], $attributes));
}

/**
 * The names of the trips the list page received, in the order they are shown.
 * Reads the paginated "trips" variable of the view, so a test checks which trips are listed and in what order.
 *
 * @param  TestResponse<Response>  $response
 * @return list<string>
 */
function listedTripNames(TestResponse $response): array
{
    /** @var AbstractPaginator<int, Trip> $trips */
    $trips = $response->viewData('trips');

    $names = $trips->getCollection()
        ->map(fn (Trip $trip): string => $trip->name)
        ->all();

    return array_values($names);
}

/**
 * The names of the drivers the list page received, in the order they are shown.
 * Reads the paginated "drivers" variable of the view, not the HTML: the bell lists driver names on every page.
 *
 * @param  TestResponse<Response>  $response
 * @return list<string>
 */
function listedDriverNames(TestResponse $response): array
{
    /** @var AbstractPaginator<int, Driver> $drivers */
    $drivers = $response->viewData('drivers');

    $names = $drivers->getCollection()
        ->map(fn (Driver $driver): string => $driver->name)
        ->all();

    return array_values($names);
}

/**
 * The names of the trips the API answered with, in the order they come.
 * Reads the JSON the way a client would, so a test checks which trips are listed and in what order.
 *
 * @param  TestResponse<Response>  $response
 * @return list<string>
 */
function apiTripNames(TestResponse $response): array
{
    $response->assertOk();

    /** @var list<string> $names */
    $names = $response->json('data.*.name');

    return $names;
}

/**
 * The totals of the statistics page: the trips of the year, all together and by status.
 * Reads the "totals" variable of the view, e.g. ['all' => 5, 'scheduled' => 1, 'in_progress' => 1, 'completed' => 2, 'cancelled' => 1].
 *
 * @param  TestResponse<Response>  $response
 * @return array<string, int>
 */
function statisticsTotals(TestResponse $response): array
{
    $response->assertOk();

    /** @var array<string, int> $totals */
    $totals = $response->viewData('totals');

    return $totals;
}

/**
 * The twelve months of the statistics page, from January to December, each one with its trips by status and its total.
 * Reads the "months" variable of the view.
 *
 * @param  TestResponse<Response>  $response
 * @return list<array<string, int>>
 */
function statisticsMonths(TestResponse $response): array
{
    $response->assertOk();

    /** @var list<array<string, int>> $months */
    $months = $response->viewData('months');

    return $months;
}

/**
 * One month of the statistics page, from 1 (January) to 12 (December).
 *
 * @param  TestResponse<Response>  $response
 * @return array<string, int>
 */
function statisticsOfMonth(TestResponse $response, int $month): array
{
    foreach (statisticsMonths($response) as $monthStatistics) {
        if ($monthStatistics['month'] === $month) {
            return $monthStatistics;
        }
    }

    throw new RuntimeException("The statistics page has no month {$month}.");
}

/**
 * The notifications of the bell, as the message and the link of each one, in the order they are shown.
 * Without a user, it asks for a new one: the notifications themselves do not depend on who looks at them.
 *
 * @return list<array{message: string, url: string}>
 */
function notifications(?User $user = null): array
{
    $user ??= User::factory()->passwordChanged()->create();

    $notifications = app(NotificationService::class)->for($user);

    return array_map(
        fn (Notification $notification): array => ['message' => $notification->message, 'url' => $notification->url],
        $notifications,
    );
}

/**
 * The messages of the notifications this user has not seen yet (the ones the bell paints with another color).
 *
 * @return list<string>
 */
function newNotificationMessages(User $user): array
{
    $notifications = app(NotificationService::class)->for($user);

    $newNotifications = array_filter(
        $notifications,
        fn (Notification $notification): bool => $notification->isNew,
    );

    return array_values(array_map(
        fn (Notification $notification): string => $notification->message,
        $newNotifications,
    ));
}

/**
 * A profile photo ready to be sent in a form. It is a fake file (no GD needed), reported as JPEG.
 */
function fakeDriverPhoto(int $kilobytes = 100): UploadedFile
{
    return UploadedFile::fake()->create('foto.jpg', $kilobytes, 'image/jpeg');
}

/**
 * Puts a photo file on the fake public disk, as if an earlier upload had saved it, and returns its path.
 * Call Storage::fake('public') first.
 */
function storedDriverPhoto(string $path = 'drivers/photos/antiga.jpg'): string
{
    Storage::disk('public')->put($path, 'photo-content');

    return $path;
}

/**
 * Fails the password five times in a row, enough to block further attempts.
 */
function lockOut(string $email): void
{
    foreach (range(1, 5) as $attempt) {
        attemptLogin($email, 'wrong-password');
    }
}
