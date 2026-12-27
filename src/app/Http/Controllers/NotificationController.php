<?php

namespace App\Http\Controllers;

use App\Services\Notifications\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService) {}

    // O sino chama esta rota ao abrir, sem recarregar a página: por isso a resposta é vazia (204)
    public function markAsRead(Request $request): Response
    {
        $user = $request->user();

        // A rota exige login, então sem usuário aqui é erro de quem chamou
        abort_if($user === null, 401);

        $this->notificationService->markAsRead($user);

        return response()->noContent();
    }
}
