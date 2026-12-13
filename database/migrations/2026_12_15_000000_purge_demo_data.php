<?php

use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Arranque con datos reales: borra todo el contenido de prueba (usuarios,
 * negocios, reseñas, promociones, mensajes, patrocinios, clasificados,
 * eventos, saldo y estadísticas). Se conservan los roles, las categorías
 * y los ajustes (precios, WhatsApp y cuenta de recargas).
 *
 * El primer super admin se crea después con `php artisan servigo:super-admin`.
 */
return new class extends Migration
{
    private const TABLES = [
        'contact_events',
        'wallet_transactions',
        'classifieds',
        'community_events',
        'sponsors',
        'messages',
        'reviews',
        'promotions',
        'products',
        'businesses',
        'sessions',
        'password_reset_tokens',
        'users',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->delete();
            }
        }

        Schema::enableForeignKeyConstraints();

        // Roles y categorías son datos del sistema, no de prueba
        (new RoleSeeder)->run();
        (new CategorySeeder)->run();
    }

    public function down(): void
    {
        // Los datos borrados no se pueden recuperar
    }
};
