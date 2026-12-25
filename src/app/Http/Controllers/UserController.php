<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Services\Users\UserService;
use Illuminate\Contracts\View\View;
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
}
