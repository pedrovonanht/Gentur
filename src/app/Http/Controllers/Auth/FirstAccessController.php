<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\FirstAccessRequest;
use App\Models\User;
use App\Services\Auth\FirstAccessResult;
use App\Services\Auth\FirstAccessService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class FirstAccessController extends Controller
{
    public function __construct(private readonly FirstAccessService $firstAccessService) {}

    public function show(): View
    {
        return view('auth.first-access');
    }

    public function update(FirstAccessRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $result = $this->firstAccessService->changeTemporaryPassword(
            $user,
            $request->string('password')->toString(),
        );

        return match ($result) {
            FirstAccessResult::PasswordChanged => redirect('/'),
            FirstAccessResult::SameAsTemporaryPassword => back()->withErrors([
                'password' => 'A nova senha deve ser diferente da senha provisória.',
            ]),
        };
    }
}
