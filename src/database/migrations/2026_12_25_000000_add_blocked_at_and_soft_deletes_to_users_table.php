<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('blocked_at')->nullable()->after('must_change_password');
            $table->softDeletes();

            // O e-mail único vira um índice parcial (abaixo), que ignora usuários deletados
            $table->dropUnique(['email']);
        });

        // Só e-mails de usuários não deletados precisam ser únicos: o e-mail de quem foi deletado fica livre
        DB::statement('CREATE UNIQUE INDEX users_email_unique ON users (email) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX users_email_unique');

        Schema::table('users', function (Blueprint $table) {
            $table->unique('email');
            $table->dropSoftDeletes();
            $table->dropColumn('blocked_at');
        });
    }
};
