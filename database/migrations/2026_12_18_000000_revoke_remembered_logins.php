<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Seguridad: se quitó "Recordar mi sesión". Se anulan los inicios de sesión
 * recordados que quedaron guardados en los navegadores (todos deben volver a entrar).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->update(['remember_token' => null]);

        // Se cierran las sesiones abiertas para que todos entren con las nuevas reglas
        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            DB::table('sessions')->delete();
        }
    }

    public function down(): void
    {
        //
    }
};
