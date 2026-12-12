<?php

namespace App\Http\Requests;

use App\Http\Controllers\BusinessController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Solo invitados, clientes y proveedores registran negocios
        return ! $this->user()?->hasRole('admin', 'delivery');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'businessName' => ['required', 'string', 'max:150'],
            'nit' => ['required', 'string', 'max:50'],
            'category' => ['required', 'string', Rule::in(BusinessController::REGISTER_CATEGORIES)],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:200'],
            'schedule' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],

            // Métodos de pago aceptados
            'accept_nequi' => ['nullable', 'boolean'],
            'accept_daviplata' => ['nullable', 'boolean'],
            'accept_bancos' => ['nullable', 'boolean'],
            'accept_efectivo' => ['nullable', 'boolean'],

            // Documentos KYC (PDF o imagen, máximo 5 MB cada uno)
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'businessName' => 'nombre comercial',
            'nit' => 'NIT o cédula',
            'phone' => 'teléfono',
            'address' => 'dirección',
            'documents.*' => 'documento',
        ];
    }
}
