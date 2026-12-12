<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Roles del sistema. El "nombre" es el valor que usa el frontend para decidir qué mostrar.
     */
    public function run(): void
    {
        $roles = [
            ['id' => Role::ADMIN, 'nombre' => 'admin', 'descripcion' => 'Administrador de la plataforma'],
            ['id' => Role::PROVIDER, 'nombre' => 'provider', 'descripcion' => 'Proveedor / dueño de negocio'],
            ['id' => Role::CLIENT, 'nombre' => 'client', 'descripcion' => 'Cliente que compra y contrata servicios'],
            ['id' => Role::DELIVERY, 'nombre' => 'delivery', 'descripcion' => 'Domiciliario que entrega pedidos'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['id' => $role['id']], $role);
        }
    }
}
