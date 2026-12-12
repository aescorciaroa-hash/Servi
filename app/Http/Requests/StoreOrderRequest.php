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
            'discount_percentage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'voucher' => ['nullable', 'image', 'max:5120'],

            // Ítems del chat: productos del catálogo o una promoción
            'items' => ['required_if:source,chat', 'array'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.promotion_id' => ['nullable', 'integer', 'exists:promotions,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }
}
