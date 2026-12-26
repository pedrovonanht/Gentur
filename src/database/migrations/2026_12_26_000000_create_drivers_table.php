<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('birth_date');
            $table->string('registration_number', 20)->unique();
            // Salvos só com números: CPF, CEP e telefone
            $table->char('cpf', 11)->unique();
            $table->string('rg', 20);
            $table->string('photo_path')->nullable();
            $table->char('zip_code', 8);
            $table->string('street');
            $table->string('number', 10);
            $table->string('city');
            $table->char('state', 2);
            $table->string('email');
            $table->string('phone', 20);
            $table->boolean('has_license')->default(false);
            // Sem CNH, os três campos abaixo ficam vazios
            $table->string('license_category', 5)->nullable();
            $table->string('license_number', 20)->nullable()->unique();
            $table->date('license_expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
