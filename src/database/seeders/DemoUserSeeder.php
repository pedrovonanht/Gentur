<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Dois administradores além do inicial, para a lista de usuários mostrar os três status:
 * o inicial fica aguardando o primeiro acesso, estes ficam ativo e bloqueado.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->passwordChanged()->create([
            'name' => 'Mariana Souza',
            'email' => 'mariana.souza@gentur.test',
        ]);

        User::factory()->passwordChanged()->blocked()->create([
            'name' => 'Ricardo Lima',
            'email' => 'ricardo.lima@gentur.test',
        ]);
    }
}
