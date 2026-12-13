<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Classified;
use App\Models\CommunityEvent;
use App\Models\ContactEvent;
use App\Models\Sponsor;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración de los ingresos sin comisiones: patrocinios, eventos, clasificados,
 * empleos, un negocio destacado, contactos medidos y movimientos de saldo.
 */
class RevenueSeeder extends Seeder
{
    public function run(): void
    {
        Sponsor::updateOrCreate(['name' => 'Cooperativa del Huila (demo)'], [
            'tagline' => 'Créditos para el comercio local de Yaguará.',
            'image' => '/images/parque_yaguara.jpg',
            'placement' => 'home',
            'starts_on' => today()->subDays(5),
            'ends_on' => today()->addMonths(2),
            'monthly_amount' => 300000,
            'is_active' => true,
        ]);
        Sponsor::updateOrCreate(['name' => 'Alcaldía Municipal (demo)'], [
            'placement' => 'ally',
            'starts_on' => today()->subMonth(),
            'ends_on' => today()->addYear(),
            'monthly_amount' => 500000,
            'is_active' => true,
        ]);
        Sponsor::updateOrCreate(['name' => 'Distribuidora La Represa (demo)'], [
            'placement' => 'category',
            'category_id' => 'comidas_rapidas',
            'starts_on' => today()->subDays(3),
            'ends_on' => today()->addMonth(),
            'monthly_amount' => 120000,
            'is_active' => true,
        ]);

        CommunityEvent::updateOrCreate(['title' => 'Festival del Bambuco Yaguareño'], [
            'description' => 'Comparsas, reinado y música en vivo en el parque principal.',
            'starts_at' => now()->addDays(10)->setTime(18, 0),
            'place' => 'Parque Ángel María Paredes',
            'image' => '/images/hero_parque_angel_maria_paredes.webp',
            'sponsor_name' => 'Cooperativa del Huila (demo)',
            'is_active' => true,
        ]);
        CommunityEvent::updateOrCreate(['title' => 'Torneo de pesca en la represa'], [
            'description' => 'Inscripciones abiertas para pescadores de la región.',
            'starts_at' => now()->addDays(24)->setTime(7, 0),
            'place' => 'Muelle de Puerto Yaguará',
            'image' => '/images/hero_muelle_puerto_yaguara.webp',
            'is_active' => true,
        ]);

        $client = User::where('email', 'cliente@servigo.com')->first();
        $provider = User::where('email', 'proveedor@servigo.com')->first();

        if ($client) {
            Classified::updateOrCreate(['title' => 'Vendo moto Boxer 2019'], [
                'user_id' => $client->id,
                'kind' => Classified::CLASSIFIED,
                'category' => 'motos',
                'description' => "Papeles al día, SOAT vigente. Excelente estado.\nSe puede ver en el centro.",
                'price' => 4200000,
                'phone' => $client->phone,
                'featured_until' => now()->addDays(5),
                'expires_at' => now()->addDays(25),
                'status' => 'active',
            ]);
            Classified::updateOrCreate(['title' => 'Arriendo apartamento cerca al parque'], [
                'user_id' => $client->id,
                'kind' => Classified::CLASSIFIED,
                'category' => 'arriendos',
                'description' => 'Dos habitaciones, baño, cocina y patio de ropas. Servicios aparte.',
                'price' => 650000,
                'phone' => $client->phone,
                'expires_at' => now()->addDays(20),
                'status' => 'active',
            ]);
        }

        if ($provider) {
            Classified::updateOrCreate(['title' => 'Se necesita auxiliar de cocina'], [
                'user_id' => $provider->id,
                'kind' => Classified::JOB,
                'category' => 'restaurantes',
                'description' => 'Turno de tarde y noche, fines de semana. Con o sin experiencia.',
                'salary' => 'Salario mínimo + propinas',
                'phone' => $provider->phone,
                'expires_at' => now()->addDays(28),
                'status' => 'active',
            ]);

            $business = Business::where('user_id', $provider->id)->orderBy('id')->first();

            if ($business && $business->contactEvents()->doesntExist()) {
                $business->update(['featured_until' => now()->addDays(2)]);

                $movements = [
                    ['type' => WalletTransaction::RECHARGE, 'concept' => 'recarga', 'description' => 'Recarga con Wompi', 'amount' => 50000, 'status' => 'approved', 'payment_method' => 'wompi', 'reviewed_at' => now()->subDays(6), 'created_at' => now()->subDays(6)],
                    ['type' => WalletTransaction::CHARGE, 'concept' => 'destacado', 'description' => "Destacado por 7 días · {$business->name}", 'amount' => 10000, 'status' => 'approved', 'subject_type' => $business->getMorphClass(), 'subject_id' => $business->id, 'created_at' => now()->subDays(5)],
                    ['type' => WalletTransaction::CHARGE, 'concept' => 'empleo', 'description' => 'Vacante: Se necesita auxiliar de cocina', 'amount' => 5000, 'status' => 'approved', 'created_at' => now()->subDays(2)],
                    ['type' => WalletTransaction::CHARGE, 'concept' => 'pauta', 'description' => 'Pauta 24 horas · Gran oferta', 'amount' => 10000, 'status' => 'approved', 'created_at' => now()->subDay()],
                ];
                foreach ($movements as $movement) {
                    // forceFill: la fecha del movimiento no es asignable en masa
                    (new WalletTransaction)->forceFill($movement + ['user_id' => $provider->id])->save();
                }

                // Visitas y contactos de las últimas dos semanas
                $types = ['view', 'view', 'view', 'whatsapp', 'whatsapp', 'call', 'directions'];
                foreach (range(0, 13) as $daysAgo) {
                    foreach (range(1, random_int(2, 6)) as $i) {
                        ContactEvent::forceCreate([
                            'business_id' => $business->id,
                            'type' => $types[array_rand($types)],
                            'session_key' => hash('sha256', "demo-{$daysAgo}-{$i}"),
                            'created_at' => now()->subDays($daysAgo)->setTime(random_int(8, 20), random_int(0, 59)),
                        ]);
                    }
                }
            }
        }

        // Una recarga por transferencia esperando revisión del administrador
        if ($client && $client->walletTransactions()->doesntExist()) {
            $client->walletTransactions()->create([
                'type' => WalletTransaction::RECHARGE,
                'concept' => 'recarga',
                'description' => 'Recarga por Nequi',
                'amount' => 20000,
                'status' => 'pending',
                'payment_method' => 'nequi',
                'voucher' => '/images/chopsuey_promo.jpg',
            ]);
        }
    }
}
