<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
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
 * Fails the password five times in a row, enough to block further attempts.
 */
function lockOut(string $email): void
{
    foreach (range(1, 5) as $attempt) {
        attemptLogin($email, 'wrong-password');
    }
}
