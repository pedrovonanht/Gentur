<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Http\Requests\Users\UserRequest;
use App\Models\User;
use App\Services\Users\BlockUserResult;
use App\Services\Users\DeleteUserResult;
use App\Services\Users\UserService;
use Illuminate\Container\Attributes\CurrentUser;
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

        return redirect()->route('users.index')->with('success', 'Usuário criado.');
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->userService->update(
            $user,
            $request->string('name')->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString(),
        );

        return redirect()->route('users.index')->with('success', 'Usuário atualizado.');
    }

    public function block(User $user, #[CurrentUser] User $admin): RedirectResponse
    {
        $result = $this->userService->block($admin, $user);

        return match ($result) {
            BlockUserResult::Blocked => redirect()->route('users.index')->with('success', 'Usuário bloqueado.'),
            BlockUserResult::CannotBlockYourself => abort(403, 'Você não pode bloquear a si mesmo.'),
        };
    }

    public function unblock(User $user): RedirectResponse
    {
        $this->userService->unblock($user);

        return redirect()->route('users.index')->with('success', 'Usuário desbloqueado.');
    }

    public function destroy(User $user, #[CurrentUser] User $admin): RedirectResponse
    {
        $result = $this->userService->delete($admin, $user);

        return match ($result) {
            DeleteUserResult::Deleted => redirect()->route('users.index')->with('success', 'Usuário deletado.'),
            DeleteUserResult::CannotDeleteYourself => abort(403, 'Você não pode deletar a si mesmo.'),
        };
    }
}
