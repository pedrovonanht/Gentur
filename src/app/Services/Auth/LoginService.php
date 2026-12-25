<?php

namespace App\Services\Auth;

use App\Models\User;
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

        // Só confere e-mail e senha, sem abrir a sessão ainda
        if (! Auth::validate(['email' => $email, 'password' => $password])) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            return LoginResult::InvalidCredentials;
        }

        RateLimiter::clear($throttleKey);

        // Com a senha errada o bloqueio não aparece (acima): ele não pode vazar para quem não sabe a senha
        $user = User::where('email', $email)->firstOrFail();

        if ($user->isBlocked()) {
            return LoginResult::Blocked;
        }

        Auth::login($user);

        return LoginResult::Success;
    }

    private function throttleKey(string $email, string $ip): string
    {
        return Str::lower($email).'|'.$ip;
    }
}
