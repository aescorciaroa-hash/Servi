<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Mensaje de texto o, si lo envía el proveedor, una cotización con valor.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'client_id' => ['nullable', 'integer', 'exists:users,id'],
            'content' => ['required_without:amount', 'nullable', 'string', 'max:2000'],
            'amount' => ['nullable', 'integer', 'min:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => 'La cotización debe ser de al menos $1.000 COP.',
        ];
    }
}
