<?php

namespace App\Http\View\Composers;

use App\Services\Notifications\Notification;
use App\Services\Notifications\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Entrega ao layout das telas admin os avisos do sino, para que toda tela os mostre sem o controller se preocupar com isso.
 * Variáveis do layout: "notifications" (lista de Notification) e "newNotificationsCount".
 */
class NotificationBellComposer
{
    public function __construct(private readonly NotificationService $notificationService) {}

    public function compose(View $view): void
    {
        $user = Auth::user();

        $notifications = $user === null ? [] : $this->notificationService->for($user);

        $newNotifications = array_filter(
            $notifications,
            fn (Notification $notification): bool => $notification->isNew,
        );

        $view->with('notifications', $notifications);
        $view->with('newNotificationsCount', count($newNotifications));
    }
}
