<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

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
 * Fails the password five times in a row, enough to block further attempts.
 */
function lockOut(string $email): void
{
    foreach (range(1, 5) as $attempt) {
        attemptLogin($email, 'wrong-password');
    }
}
