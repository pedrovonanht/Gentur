<?php

namespace App\Providers;

use App\Http\View\Composers\NotificationBellComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // O layout das telas admin recebe os avisos do sino (ver resources/views/components/layouts/admin.blade.php)
        View::composer('components.layouts.admin', NotificationBellComposer::class);
    }
}
