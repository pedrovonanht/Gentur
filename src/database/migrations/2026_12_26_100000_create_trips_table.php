<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            // restrict: veículo ou motorista com viagens não pode ser deletado
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('origin');
            $table->string('destination');
            // Guardados em UTC; a tela converte para o horário de São Paulo
            $table->timestampTz('departure_at')->index();
            $table->timestampTz('arrival_at');
            // Vazio (null) = automático: o status segue o relógio (ver Trip::status())
            $table->string('status', 20)->nullable();
            $table->string('category', 30);
            $table->decimal('ticket_price', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
