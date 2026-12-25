<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginService
{
    private const MAX_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 300;

    public function attempt(string $email, string $password, string $ip): LoginResult
    {
        $throttleKey = $this->throttleKey($email, $ip);

        // O bloqueio vem antes de conferir a senha: durante ele, nem a senha certa entra
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return LoginResult::TooManyAttempts;
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password])) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            return LoginResult::InvalidCredentials;
        }

        RateLimiter::clear($throttleKey);

        return LoginResult::Success;
    }

    private function throttleKey(string $email, string $ip): string
    {
        return Str::lower($email).'|'.$ip;
    }
}
