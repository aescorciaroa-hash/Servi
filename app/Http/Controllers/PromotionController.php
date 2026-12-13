<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePromotionRequest;
use App\Models\Business;
use App\Models\Promotion;
use App\Models\Setting;
use App\Services\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PromotionController extends Controller
{
    public const DURATION_HOURS = 24;

    /**
     * Pauta del negocio en la vitrina de la portada durante 24 horas. Se paga con el saldo
     * prepago: si alcanza, se publica de inmediato.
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

        $fee = Setting::price('price_promotion');

        if ($user->balance < $fee) {
            return response()->json([
                'message' => 'Tu saldo no alcanza para la pauta ($'.number_format($fee, 0, ',', '.').'). Recarga tu saldo y vuelve a intentarlo.',
                'needsRecharge' => true,
            ], 422);
        }

        $image = $validated['image_url'] ?? '/images/chopsuey_promo.jpg';
        if ($request->hasFile('image')) {
            $fileName = 'media_promo_'.time().'_'.Str::random(6).'.'.$request->file('image')->getClientOriginalExtension();
            $request->file('image')->storeAs('', $fileName, 'uploads');
            $image = '/uploads/'.$fileName;
        }

        $reference = 'SG-ADV-'.now()->timestamp;

        $promotion = DB::transaction(function () use ($validated, $business, $user, $fee, $image, $reference) {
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
                'amount' => $fee,
                'duration_hours' => self::DURATION_HOURS,
                'status' => 'active',
                'starts_at' => now(),
                'expires_at' => now()->addHours(self::DURATION_HOURS),
                'payment_method' => 'saldo',
                'payment_reference' => $reference,
            ]);

            Wallet::charge($user, $fee, 'pauta', 'Pauta 24 horas · '.$validated['title'], $promotion);

            return $promotion;
        });

        return response()->json([
            'message' => '¡Promoción publicada con éxito!',
            'status' => $promotion->status,
            'reference' => $reference,
            'balance' => $user->balance,
            'promotion' => $promotion->toCard(),
        ], 201);
    }
}
