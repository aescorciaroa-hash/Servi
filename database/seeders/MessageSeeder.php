<?php

namespace Database\Seeders;

use App\Models\Message;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder
{
    /**
     * Mensajes de clientes al dueño de Food Factory (users.id = 2) para la bandeja de entrada.
     */
    public function run(): void
    {
        $messages = [
            ['id' => 1, 'sender_id' => 19, 'content' => 'Hola, ¿tienen disponibilidad de Quesillo de kilo para hoy?', 'is_read' => false, 'created_at' => now()->subMinutes(5)],
            ['id' => 2, 'sender_id' => 20, 'content' => '¿A qué hora abren el domingo?', 'is_read' => true, 'created_at' => now()->subDay()],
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
