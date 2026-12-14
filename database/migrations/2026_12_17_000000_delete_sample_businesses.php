<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Borra los negocios de ejemplo del sistema anterior (los de cuentas @servigo.com,
 * como Food Factory, Josetovart o Hotel El Chuira) con sus productos, fotos,
 * reseñas, promociones y estadísticas, y las cuentas de negocio de ejemplo.
 * Los negocios que registraron personas reales no se tocan, y los super admin tampoco.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sampleOwners = DB::table('users')
            ->where('email', 'like', '%@servigo.com')
            ->where('role_id', '!=', Role::ADMIN)
            ->pluck('id');

        if ($sampleOwners->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($sampleOwners) {
            // Productos, reseñas, promociones y estadísticas se borran en cascada con el negocio
            DB::table('businesses')->whereIn('user_id', $sampleOwners)->delete();
            DB::table('users')->whereIn('id', $sampleOwners)->delete();
        });
    }

    public function down(): void
    {
        // Lo borrado no se puede recuperar
    }
};
