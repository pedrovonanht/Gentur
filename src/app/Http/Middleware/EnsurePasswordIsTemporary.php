<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Libera a tela de primeiro acesso só para quem ainda usa a senha provisória.
 */
class EnsurePasswordIsTemporary
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->must_change_password) {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
