<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Checkout del carrito ("cart") o cierre de compra dentro del chat de ventas ("chat").
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source' => ['required', 'in:cart,chat'],
            'business_id' => ['required_if:source,chat', 'nullable', 'integer', 'exists:businesses,id'],
            'delivery_mode' => ['required', 'in:delivery,pickup'],
            'payment_method' => ['required', 'in:nequi,daviplata,bancos,efectivo'],
            'address' => ['nullable', 'string', 'max:255'],
            // El descuento nunca llega como porcentaje: se envía la promoción y el servidor la valida
            'discount_promotion_id' => ['nullable', 'integer', 'exists:promotions,id'],
            // Los pagos por transferencia necesitan el comprobante para que el negocio lo verifique
            'voucher' => ['required_unless:payment_method,efectivo', 'nullable', 'image', 'max:5120'],

            // Ítems del chat: productos del catálogo o una promoción
            'items' => ['required_if:source,chat', 'array'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.promotion_id' => ['nullable', 'integer', 'exists:promotions,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'voucher.required_unless' => 'Adjunta la captura del comprobante de tu transferencia para que el negocio pueda verificar el pago.',
            'voucher.image' => 'El comprobante debe ser una imagen (captura de pantalla).',
            'voucher.max' => 'El comprobante no puede pesar más de 5 MB.',
        ];
    }
}
