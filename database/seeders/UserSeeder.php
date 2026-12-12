<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Cuentas de prueba (todas con contraseña: password).
     * Las cuatro primeras son las de los botones de "Accesos Rápidos Demo" del login.
     */
    public function run(): void
    {
        $users = [
            // Cuentas demo principales
            ['id' => 1, 'role_id' => Role::ADMIN, 'name' => 'Administrador General', 'email' => 'admin@servigo.com', 'phone' => '300 000 0000', 'address' => 'Sede Principal, Yaguará'],
            ['id' => 2, 'role_id' => Role::PROVIDER, 'name' => 'Food Factory Propietario', 'email' => 'proveedor@servigo.com', 'phone' => '315 892 3456', 'address' => 'Calle 6 # 3-15, Yaguará'],
            ['id' => 3, 'role_id' => Role::CLIENT, 'name' => 'Carlos Mendoza', 'email' => 'cliente@servigo.com', 'phone' => '318 765 4321', 'address' => 'Carrera 4 # 5-20, Centro, Yaguará', 'avatar' => 'https://i.pravatar.cc/150?img=11'],
            ['id' => 4, 'role_id' => Role::DELIVERY, 'name' => 'Juan Pérez', 'email' => 'repartidor@servigo.com', 'phone' => '320 987 6543', 'address' => 'Yaguará, Huila', 'vehicle' => 'Moto Honda CB125', 'plate' => 'ABC-12D', 'avatar' => 'https://images.unsplash.com/photo-1599566150163-29194dcaad36?auto=format&fit=crop&q=80&w=200'],

            // Dueños de los demás negocios del directorio
            ['id' => 5, 'role_id' => Role::PROVIDER, 'name' => 'Budaphone Soporte', 'email' => 'budaphone@servigo.com', 'phone' => '314 461 8379', 'address' => 'Parque Principal, Yaguará'],
            ['id' => 6, 'role_id' => Role::PROVIDER, 'name' => 'José Tovar', 'email' => 'josetovart@servigo.com', 'phone' => '312 455 7890', 'address' => 'Calle 5 # 3-40, Yaguará'],
            ['id' => 7, 'role_id' => Role::PROVIDER, 'name' => 'MultimediaShop Doctor Móvil', 'email' => 'multimediashop@servigo.com', 'phone' => '313 222 1100', 'address' => 'Calle 3 # 5-73, Yaguará'],
            ['id' => 8, 'role_id' => Role::PROVIDER, 'name' => 'Carlos Fresitas', 'email' => 'fresitas@servigo.com', 'phone' => '310 555 2211', 'address' => 'Yaguará, Huila'],
            ['id' => 9, 'role_id' => Role::PROVIDER, 'name' => 'Restaurante Jinlong', 'email' => 'jinlong@servigo.com', 'phone' => '314 406 6458', 'address' => 'Yaguará, Huila'],
            ['id' => 10, 'role_id' => Role::PROVIDER, 'name' => 'Hotel El Chuira', 'email' => 'hotelchuira@servigo.com', 'phone' => '311 234 5678', 'address' => 'Yaguará, Huila'],
            ['id' => 11, 'role_id' => Role::PROVIDER, 'name' => 'Burritos Pan', 'email' => 'burritospan@servigo.com', 'phone' => '316 777 8899', 'address' => 'Yaguará, Huila'],
            ['id' => 12, 'role_id' => Role::PROVIDER, 'name' => "Ninfa's Burger", 'email' => 'ninfasburger@servigo.com', 'phone' => '317 888 9900', 'address' => 'Yaguará, Huila'],
            ['id' => 13, 'role_id' => Role::PROVIDER, 'name' => 'Estética Uñas', 'email' => 'unas@servigo.com', 'phone' => '318 999 0011', 'address' => 'Yaguará, Huila'],
            ['id' => 14, 'role_id' => Role::PROVIDER, 'name' => 'Ferretería El Constructor', 'email' => 'ferreteria@servigo.com', 'phone' => '319 111 2233', 'address' => 'Yaguará, Huila'],
            ['id' => 15, 'role_id' => Role::PROVIDER, 'name' => 'Veterinaria Mascotas Felices', 'email' => 'veterinaria@servigo.com', 'phone' => '320 222 3344', 'address' => 'Yaguará, Huila'],
            ['id' => 16, 'role_id' => Role::PROVIDER, 'name' => 'Barber Shop VIP', 'email' => 'barberia@servigo.com', 'phone' => '321 333 4455', 'address' => 'Yaguará, Huila'],
            ['id' => 17, 'role_id' => Role::PROVIDER, 'name' => 'Supermercado El Ahorro', 'email' => 'supermercado@servigo.com', 'phone' => '322 444 5566', 'address' => 'Yaguará, Huila'],
            ['id' => 18, 'role_id' => Role::PROVIDER, 'name' => 'Juan Fernando Castro', 'email' => 'asadoselgordo@servigo.com', 'phone' => '312 888 9900', 'address' => 'Calle 8 # 2-10, Yaguará'],

            // Clientes que aparecen en la bandeja de entrada del proveedor
            ['id' => 19, 'role_id' => Role::CLIENT, 'name' => 'Laura Morales', 'email' => 'laura@servigo.com', 'phone' => '315 111 2222', 'address' => 'Barrio El Carmen, Yaguará', 'avatar' => 'https://i.pravatar.cc/150?img=47'],
            ['id' => 20, 'role_id' => Role::CLIENT, 'name' => 'Andrés Felipe', 'email' => 'andres@servigo.com', 'phone' => '316 333 4444', 'address' => 'Barrio San Pedro, Yaguará', 'avatar' => 'https://i.pravatar.cc/150?img=14'],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['id' => $user['id']],
                $user + ['password' => Hash::make('password'), 'estado' => 'activo'],
            );
        }
    }
}
