<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePromotionRequest;
use App\Models\Business;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PromotionController extends Controller
{
    public const FEE = 10000;

    public const DURATION_HOURS = 24;

    /**
     * Activa la pauta pagada del proveedor: aparece 24 horas en la portada.
     */
    public function store(StorePromotionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $business = ! empty($validated['business_id'])
            ? Business::findOrFail($validated['business_id'])
            : $user->businesses()->orderBy('id')->first();

        if (! $business || ! $business->isOwnedBy($user)) {
            return response()->json(['message' => 'Solo puedes pautar promociones de tu propio negocio.'], 403);
        }

        $image = $validated['image_url'] ?? '/images/chopsuey_promo.jpg';
        if ($request->hasFile('image')) {
            $fileName = 'media_promo_'.time().'_'.Str::random(6).'.'.$request->file('image')->getClientOriginalExtension();
            $request->file('image')->storeAs('', $fileName, 'uploads');
            $image = '/uploads/'.$fileName;
        }

        $reference = $validated['payment_reference'] ?? 'SG-ADV-'.now()->timestamp;

        $promotion = Promotion::create([
            'business_id' => $business->id,
            'plan' => 'destacado_24h',
            'display_name' => $validated['display_name'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'image' => $image,
            'promo_type' => $validated['promo_type'],
            'price' => $validated['promo_type'] === 'fixed' ? $validated['price'] : null,
            'discount_percentage' => $validated['promo_type'] === 'percentage' ? $validated['discount_percentage'] : null,
            'category_icon' => $validated['category_icon'],
            'color' => $validated['color'],
            'border' => 'border-white/10',
            'days_left' => 1,
            'amount' => self::FEE,
            'duration_hours' => self::DURATION_HOURS,
            'status' => 'active',
            'starts_at' => now(),
            'expires_at' => now()->addHours(self::DURATION_HOURS),
            'payment_method' => $validated['payment_method'],
            'payment_reference' => $reference,
            'transaction_id' => $validated['transaction_id'] ?? 'WPI-'.random_int(100000, 999999),
        ]);

        return response()->json([
            'message' => '¡Promoción Publicada con Éxito!',
            'reference' => $reference,
            'promotion' => $promotion->toCard(),
        ], 201);
    }
}
