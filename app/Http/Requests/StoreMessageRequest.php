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
     * Mensaje de texto entre un cliente y un negocio.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'client_id' => ['nullable', 'integer', 'exists:users,id'],
            'content' => ['required', 'string', 'max:2000'],
        ];
    }
}
