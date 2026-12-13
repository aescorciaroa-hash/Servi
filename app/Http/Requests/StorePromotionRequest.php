<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Datos del anuncio y del pago de la pauta ($10.000 COP / 24h).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'business_id' => ['nullable', 'integer', 'exists:businesses,id'],
            'display_name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:45'],
            'description' => ['required', 'string', 'max:130'],
            'promo_type' => ['required', 'in:fixed,percentage'],
            'price' => ['nullable', 'required_if:promo_type,fixed', 'integer', 'min:1'],
            'discount_percentage' => ['nullable', 'required_if:promo_type,percentage', 'integer', 'min:1', 'max:100'],
            'category_icon' => ['required', 'in:Utensils,ShoppingBag,Hotel,PenTool,Zap'],
            'color' => ['required', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'max:5120'],
            'image_url' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', 'in:wompi,nequi,daviplata'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'transaction_id' => ['required_if:payment_method,wompi', 'nullable', 'string', 'max:100'],
            'voucher' => ['required_unless:payment_method,wompi', 'nullable', 'image', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transaction_id.required_if' => 'No recibimos la transacción de Wompi. Intenta pagar de nuevo.',
            'voucher.required_unless' => 'Adjunta la captura del comprobante de tu transferencia.',
            'voucher.image' => 'El comprobante debe ser una imagen (captura de pantalla).',
        ];
    }
}
