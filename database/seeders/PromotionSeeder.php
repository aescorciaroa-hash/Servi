<?php

namespace Database\Seeders;

use App\Models\Promotion;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    /**
     * Pautas publicitarias pagadas ($10.000 COP / 24 horas) que se ven en el Home.
     * Vuelve a ejecutar este seeder para renovarlas: duran 24 horas desde que se crean.
     */
    public function run(): void
    {
        $promotions = [
            [
                'id' => 1,
                'business_id' => 2, // Josetovart
                'display_name' => 'TATTOO STUDIO',
                'category_icon' => 'PenTool',
                'title' => '¡Apertura Diablo Est. 2024!',
                'description' => 'Conoce nuestro nuevo estudio. ¡Cotiza tu tatuaje hoy mismo y lleva tu idea a la piel!',
                'image' => '/images/tattoo_promo.jpg',
                'promo_type' => 'fixed',
                'days_left' => 2,
                'color' => 'from-[#2b080b] via-[#3d0f15] to-[#150406]',
                'border' => 'border-red-900/30',
                'payment_method' => 'wompi',
                'hours_ago' => 0,
            ],
            [
                'id' => 2,
                'business_id' => 6, // Restaurante Chino Jinlong
                'display_name' => 'RESTAURANTE CHINO',
                'category_icon' => 'Utensils',
                'title' => '¡Descuento en Chop Suey!',
                'description' => 'Solo por hoy: disfruta de nuestro delicioso Chop Suey con arroz frito a un precio especial. ¡Aprovecha!',
                'image' => '/images/chopsuey_promo.jpg',
                'promo_type' => 'fixed',
                'price' => 15000,
                'days_left' => 2,
                'color' => 'from-[#ff5500] via-[#ff6a00] to-[#e64700]',
                'border' => 'border-orange-500/30',
                'payment_method' => 'nequi',
                'hours_ago' => 2,
            ],
            [
                'id' => 3,
                'business_id' => 7, // Hotel El Chuira
                'display_name' => 'HOTEL EL OLIVAR',
                'category_icon' => 'Hotel',
                'title' => '15% OFF en Alojamiento',
                'description' => 'Reserva tu habitación este fin de semana y obtén un 15% de descuento en tu estadía.',
                'image' => '/images/hotel_promo.jpg',
                'promo_type' => 'percentage',
                'discount_percentage' => 15,
                'days_left' => 1,
                'color' => 'from-[#0052cc] via-[#0066ff] to-[#0040aa]',
                'border' => 'border-blue-500/30',
                'payment_method' => 'wompi',
                'hours_ago' => 10,
            ],
        ];

        foreach ($promotions as $promotion) {
            $startsAt = now()->subHours($promotion['hours_ago']);
            unset($promotion['hours_ago']);

            Promotion::updateOrCreate(['id' => $promotion['id']], $promotion + [
                'plan' => 'destacado_24h',
                'amount' => 10000,
                'duration_hours' => 24,
                'status' => 'active',
                'starts_at' => $startsAt,
                'expires_at' => $startsAt->copy()->addHours(24),
                'payment_reference' => 'SG-ADV-SEED-'.$promotion['id'],
                'transaction_id' => 'WPI-SEED-'.$promotion['id'],
            ]);
        }
    }
}
