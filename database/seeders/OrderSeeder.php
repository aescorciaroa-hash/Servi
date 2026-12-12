<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Order;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Pedidos y mensajes de ejemplo para los paneles del domiciliario y del proveedor.
     */
    public function run(): void
    {
        // Pedido en camino asignado al domiciliario (pago en efectivo contra entrega)
        $order = Order::updateOrCreate(['id' => 1], [
            'order_number' => 'ORD-20261020-YAG01',
            'user_id' => 3,          // Carlos Mendoza (cliente)
            'business_id' => 1,      // Food Factory
            'delivery_user_id' => 4, // Juan Pérez (domiciliario)
            'customer_name' => 'Carlos Mendoza',
            'customer_phone' => '318 765 4321',
            'customer_address' => 'Carrera 4 # 5-20, Centro, Yaguará',
            'notes' => 'Tocar el timbre de la reja blanca',
            'delivery_mode' => 'delivery',
            'distance_km' => 1.2,
            'payment_method' => 'Efectivo',
            'payment_status' => 'pending',
            'subtotal' => 36000,
            'delivery_fee' => 4000,
            'total_amount' => 40000,
            'status' => 'in_transit',
        ]);
        $order->forceFill(['created_at' => now()->subMinutes(5)])->save();

        $order->items()->updateOrCreate(['id' => 1], [
            'product_id' => 1,
            'product_name' => 'Hamburguesa Especial',
            'price' => 18000,
            'quantity' => 2,
            'subtotal' => 36000,
        ]);

        // Pedido ya entregado que aparece en la bandeja del proveedor
        $delivered = Order::updateOrCreate(['id' => 2], [
            'order_number' => 'ORD-20261020-YAG02',
            'user_id' => 19,         // Laura Morales
            'business_id' => 1,
            'delivery_user_id' => 4,
            'customer_name' => 'Laura Morales',
            'customer_phone' => '315 111 2222',
            'customer_address' => 'Barrio El Carmen, Yaguará',
            'delivery_mode' => 'delivery',
            'distance_km' => 3.5,
            'payment_method' => 'Nequi',
            'payment_status' => 'paid',
            'subtotal' => 18000,
            'delivery_fee' => 4000,
            'total_amount' => 22000,
            'status' => 'delivered',
        ]);
        $delivered->forceFill(['created_at' => now()->subHour()])->save();

        $delivered->items()->updateOrCreate(['id' => 2], [
            'product_name' => 'Combo Yaguareño',
            'price' => 18000,
            'quantity' => 1,
            'subtotal' => 18000,
        ]);

        // Mensajes de clientes al dueño de Food Factory (users.id = 2)
        $messages = [
            ['id' => 1, 'sender_id' => 3, 'content' => 'Hola, ¿tienen disponibilidad de Quesillo de kilo para hoy?', 'is_read' => false, 'created_at' => now()->subMinutes(5)],
            ['id' => 2, 'sender_id' => 20, 'content' => 'Muchas gracias, todo llegó perfecto y caliente.', 'is_read' => true, 'created_at' => now()->subDay()],
        ];

        foreach ($messages as $message) {
            $createdAt = $message['created_at'];
            unset($message['created_at']);

            Message::updateOrCreate(['id' => $message['id']], $message + [
                'receiver_id' => 2,
                'business_id' => 1,
                'type' => 'text',
            ])->forceFill(['created_at' => $createdAt])->save();
        }
    }
}
