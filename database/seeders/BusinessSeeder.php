<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class BusinessSeeder extends Seeder
{
    /**
     * Dueño (users.id) de cada negocio del directorio, según su clave en data/businesses.json.
     */
    private const OWNERS = [
        'food_factory_1' => 2,
        'tattoo_1' => 6,
        'tecnologia_0' => 5,
        'tecnologia_1' => 7,
        'fresitas_carlitos' => 8,
        'comidas_tipicas_0' => 9,
        'hoteles_0' => 10,
        'panaderia_0' => 11,
        'hamburguesas_0' => 12,
        'servicio_1' => 13,
        'ferreteria_1' => 14,
        'veterinaria_1' => 15,
        'barberia_1' => 16,
        'supermercado_1' => 17,
    ];

    /**
     * Negocios del directorio de Yaguará con su catálogo y reseñas.
     */
    public function run(): void
    {
        $businesses = json_decode(file_get_contents(__DIR__.'/data/businesses.json'), true);
        $reviewsByCategory = json_decode(file_get_contents(__DIR__.'/data/reviews.json'), true);

        foreach ($businesses as $index => $data) {
            $business = Business::updateOrCreate(['id' => $index + 1], [
                'user_id' => self::OWNERS[$data['id']],
                'category_id' => $data['categoryId'],
                'category_label' => $data['category'],
                'name' => $data['name'],
                'type' => $data['type'],
                'description' => $data['description'],
                'location' => $data['location'],
                'distance' => $data['distance'],
                'address' => $data['address'] ?? null,
                'phone' => '314 406 6458',
                'rating' => (float) $data['rating'],
                'reviews_count' => $data['reviews'],
                'response_time' => $data['responseTime'],
                // El negocio "(Pendiente)" se publicó sin el sello de verificación
                'verified' => $data['verified'],
                'verification_status' => 'approved',
                'is_open' => true,
                'availability_note' => $data['id'] === 'comidas_tipicas_0' ? 'Abierto y recibiendo pedidos normalmente' : null,
                'avatar' => $data['avatar'],
                'cover_image' => $data['image'],
                'image_banner' => $data['bannerImage'] ?? null,
                'highlights' => $data['highlights'] ?? [],
                'gallery' => $data['gallery'] ?? [],
                'payment_methods' => ['nequi', 'daviplata', 'bancos', 'efectivo'],
            ]);

            $business->products()->delete();
            foreach ($data['products'] ?? [] as $product) {
                Product::create([
                    'business_id' => $business->id,
                    'name' => $product['name'],
                    'category' => $product['category'] ?? null,
                    'description' => $product['description'] ?? null,
                    'price' => $product['price'],
                    'unit' => $product['unit'] ?? 'unidad',
                    'image' => $product['image'] ?? null,
                ]);
            }

            $business->reviews()->delete();
            $reviews = $reviewsByCategory[$data['categoryId']] ?? $reviewsByCategory['comidas_tipicas'];
            foreach ($reviews as $review) {
                $createdAt = $this->dateFromLabel($review['date']);

                Review::create([
                    'business_id' => $business->id,
                    'author_name' => $review['author'],
                    'author_avatar' => $review['avatar'],
                    'rating' => $review['rating'],
                    'comment' => $review['comment'],
                    'likes' => $review['likes'],
                    'verified_purchase' => $review['verifiedPurchase'],
                ])->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
            }
        }

        // Solicitud de registro pendiente de revisión KYC por el administrador
        Business::updateOrCreate(['id' => count($businesses) + 1], [
            'user_id' => 18,
            'category_id' => 'comidas_tipicas',
            'category_label' => 'Comidas Típicas & Quesillos',
            'name' => 'Asados El Gordo (Pendiente de Aprobación)',
            'type' => 'commerce',
            'description' => 'Deliciosos asados al carbón y carnes a la llanera.',
            'address' => 'Calle 8 # 2-10',
            'phone' => '312 888 9900',
            'response_time' => 'Pendiente',
            'verified' => false,
            'verification_status' => 'pending',
            'owner_name' => 'Juan Fernando Castro',
            'nit' => '1075333444',
            'document_type' => 'Cédula de Ciudadanía',
            'document_number' => '1075333444',
            'distance' => '0.8 km',
            'avatar' => '/uploads/servigo-icon.png',
            'payment_methods' => ['efectivo'],
        ])->forceFill(['created_at' => now()->subDay()])->save();
    }

    /**
     * Convierte textos como "Hace 2 semanas" en una fecha real.
     */
    private function dateFromLabel(string $label): Carbon
    {
        $label = mb_strtolower($label);

        if ($label === 'hoy') {
            return now()->subHours(2);
        }

        if ($label === 'ayer') {
            return now()->subDay();
        }

        preg_match('/hace (\d+) (día|días|semana|semanas|mes|meses)/u', $label, $match);
        $amount = (int) ($match[1] ?? 1);

        return match ($match[2] ?? 'días') {
            'semana', 'semanas' => now()->subWeeks($amount),
            'mes', 'meses' => now()->subMonths($amount),
            default => now()->subDays($amount),
        };
    }
}
