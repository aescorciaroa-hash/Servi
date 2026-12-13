<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // En producción solo se cargan los datos del sistema, nunca los de prueba
        if (app()->isProduction()) {
            $this->call([RoleSeeder::class, CategorySeeder::class]);

            return;
        }

        $this->call([
            RoleSeeder::class,
            CategorySeeder::class,
            UserSeeder::class,
            BusinessSeeder::class,
            PromotionSeeder::class,
            MessageSeeder::class,
            RevenueSeeder::class,
        ]);
    }
}
