<?php

namespace Database\Seeders;

use App\Models\Deal;
use App\Models\FlaggedChat;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class ModerationSeeder extends Seeder
{
    /**
     * Datos del panel de administración: tratos con comisión, chats marcados y ajustes.
     */
    public function run(): void
    {
        Setting::put('commission_percentage', 5);
        Setting::put('moderation_notifications', 1);

        $deals = [
            ['code' => 'deal_001', 'conversation_id' => 'chat_12', 'business_id' => 1, 'provider_name' => 'Food Factory', 'consumer_name' => 'Carlos Mendoza', 'title' => 'Hamburguesa Especial Artesanal x2', 'amount' => 36000, 'commission_amount' => 1800, 'hours_ago' => 4],
            ['code' => 'deal_002', 'conversation_id' => 'chat_15', 'business_id' => 3, 'provider_name' => 'Budaphone', 'consumer_name' => 'Diana Torres', 'title' => 'Diagnóstico Especializado de Celular', 'amount' => 10000, 'commission_amount' => 500, 'hours_ago' => 8],
        ];

        foreach ($deals as $deal) {
            $createdAt = now()->subHours($deal['hours_ago']);
            unset($deal['hours_ago']);

            Deal::updateOrCreate(['code' => $deal['code']], $deal + [
                'commission_rate' => 0.05,
                'status' => 'confirmed',
                'municipality' => 'Yaguará',
            ])->forceFill(['created_at' => $createdAt])->save();
        }

        $flagged = [
            ['id' => 1, 'conversation_id' => 'chat_88', 'provider_name' => 'Servicio de Acarreos Pérez', 'consumer_name' => 'Mariana López', 'flagged_reason' => 'Intento de evasión de plataforma', 'detected_keyword' => 'nequi', 'snippet' => 'Págueme por nequi al 3125556677 directo para no pagar comisión aquí'],
            ['id' => 2, 'conversation_id' => 'chat_92', 'provider_name' => 'Electricista Tovar', 'consumer_name' => 'Camilo Rojas', 'flagged_reason' => 'Compartió número personal sin cierre', 'detected_keyword' => 'whatsapp', 'snippet' => 'Escríbame al whatsapp 3004445566 y cuadramos más barato'],
        ];

        foreach ($flagged as $chat) {
            FlaggedChat::updateOrCreate(['id' => $chat['id']], $chat + ['status' => 'unresolved']);
        }
    }
}
