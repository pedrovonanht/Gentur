<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginResult;
use App\Services\Auth\LoginService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class LoginController extends Controller
{
    public function __construct(private readonly LoginService $loginService) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $result = $this->loginService->attempt(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            (string) $request->ip(),
        );

        if ($result === LoginResult::Success) {
            // Gera um novo id de sessão após o login (evita session fixation)
            $request->session()->regenerate();

            return redirect()->intended('/');
        }

        $message = match ($result) {
            LoginResult::InvalidCredentials => 'E-mail ou senha incorretos.',
            LoginResult::TooManyAttempts => 'Muitas tentativas. Tente novamente em alguns minutos.',
        };

        return back()->withErrors(['email' => $message])->onlyInput('email');
    }
}
