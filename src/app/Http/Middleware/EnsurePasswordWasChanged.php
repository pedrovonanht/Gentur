<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Barra quem ainda usa a senha provisória: só a tela de primeiro acesso fica liberada.
 */
class EnsurePasswordWasChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password) {
            return redirect()->route('first-access');
        }

        return $next($request);
    }
}
