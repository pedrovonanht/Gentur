<?php

use App\Http\Controllers\Api\TripController;
use Illuminate\Support\Facades\Route;

// O Laravel põe o prefixo /api em todas as rotas deste arquivo; aqui entra só a versão
Route::prefix('v1')->group(function () {
    Route::get('/trips', [TripController::class, 'index'])->name('api.trips.index');
});
