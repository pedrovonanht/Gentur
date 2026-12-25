<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('prefix', 20)->unique();
            $table->string('name');
            // Salva em maiúsculas e sem hífen (ex.: IVS2622)
            $table->string('plate', 10)->unique();
            $table->string('model');
            // Marca do chassi (ex.: Scania), não o número
            $table->string('chassis');
            $table->smallInteger('year');
            $table->smallInteger('capacity');
            $table->string('type', 30);
            $table->string('seat_type', 30);
            $table->jsonb('amenities')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
