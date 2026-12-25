<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Http\Requests\Users\UserRequest;
use App\Models\User;
use App\Services\Users\UserService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private readonly UserService $userService) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        // Valor que não existe na enum (ex.: ?status=abc) vira null: sem filtro
        $status = $request->enum('status', UserStatus::class);

        return view('users.index', [
            'users' => $this->userService->list($search, $status)->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->userService->create(
            $request->string('name')->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString(),
        );

        return redirect()->route('users.index');
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->userService->update(
            $user,
            $request->string('name')->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString(),
        );

        return redirect()->route('users.index');
    }
}
