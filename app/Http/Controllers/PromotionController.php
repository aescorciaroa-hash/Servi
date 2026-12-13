<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePromotionRequest;
use App\Models\Business;
use App\Models\Message;
use App\Models\Promotion;
use App\Services\Wompi;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PromotionController extends Controller
{
    public const FEE = 10000;

    public const DURATION_HOURS = 24;

    public const WOMPI_REFERENCE_PREFIX = 'SG-PROMO-';

    /**
     * Pauta pagada del proveedor (24 horas en la portada).
     *
     * - Wompi: el servidor consulta la transacción en Wompi y la activa solo si está aprobada.
     * - Nequi / Daviplata: se guarda el comprobante y queda pendiente hasta que el administrador
     *   lo verifique (Admin → Negocios → Pautas por verificar).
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

        $isWompi = $validated['payment_method'] === 'wompi';
        $transactionId = $validated['transaction_id'] ?? null;
        $voucher = null;

        if ($isWompi) {
            $alreadyUsed = $transactionId && (
                Promotion::where('transaction_id', $transactionId)->exists()
                || Message::where('payment_transaction_id', $transactionId)->exists()
            );

            if (! $transactionId || $alreadyUsed || ! Wompi::isApproved($transactionId, self::FEE * 100, self::WOMPI_REFERENCE_PREFIX)) {
                return response()->json(['message' => 'No pudimos confirmar el pago con Wompi. Si se te descontó el dinero, comunícate con Servi-Go.'], 422);
            }
        } else {
            $fileName = 'media_promo_voucher_'.time().'_'.Str::random(6).'.'.$request->file('voucher')->getClientOriginalExtension();
            $request->file('voucher')->storeAs('', $fileName, 'uploads');
            $voucher = '/uploads/'.$fileName;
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
            'status' => $isWompi ? 'active' : 'pending',
            'starts_at' => $isWompi ? now() : null,
            'expires_at' => $isWompi ? now()->addHours(self::DURATION_HOURS) : null,
            'payment_method' => $validated['payment_method'],
            'payment_reference' => $reference,
            'transaction_id' => $isWompi ? $transactionId : null,
            'payment_voucher' => $voucher,
        ]);

        return response()->json([
            'message' => $isWompi
                ? '¡Promoción Publicada con Éxito!'
                : 'Recibimos tu comprobante. La promoción se publicará cuando verifiquemos el pago.',
            'status' => $promotion->status,
            'reference' => $reference,
            'promotion' => $promotion->toCard(),
        ], 201);
    }
}
