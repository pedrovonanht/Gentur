<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Dados de exemplo para quem baixa o projeto já encontrar as telas preenchidas.
 * Só cria se o banco ainda não tem veículos, motoristas nem viagens, então rodar o seed de novo não duplica nada.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Vehicle::exists() || Driver::exists() || Trip::exists()) {
            $this->command->info('O banco já tem dados; os dados de exemplo não foram criados.');

            return;
        }

        // Tudo ou nada: uma falha no meio não deixa veículos e motoristas sem viagens
        DB::transaction(function (): void {
            $this->call([
                DemoUserSeeder::class,
                DemoVehicleSeeder::class,
                DemoDriverSeeder::class,
                DemoTripSeeder::class,
            ]);
        });
    }
}
