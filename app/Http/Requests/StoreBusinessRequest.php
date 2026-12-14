<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro gratuito de un negocio en el directorio.
 * Sin documentos ni datos de cobro: esos solo se piden para el sello verificado (opcional).
 */
class StoreBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Solo invitados, clientes y proveedores registran negocios
        return ! $this->user()?->hasRole('admin');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'businessName' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['commerce', 'service'])],
            'category' => ['required', 'string', Rule::in([...Category::pluck('id')->all(), 'otra'])],
            'category_other' => ['nullable', 'required_if:category,otra', 'string', 'max:60'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:200'],
            'schedule' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'max:5120'],

            // Formas de pago que acepta en su local (solo informativas)
            'payment_methods' => ['nullable', 'array'],
            'payment_methods.*' => [Rule::in(['efectivo', 'nequi', 'daviplata', 'bancos'])],
        ];

        // Quien no tiene sesión crea su cuenta en el mismo formulario
        if (! $this->user()) {
            $rules += [
                'owner_name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:100', 'unique:users,email'],
                'password' => ['required', 'string', 'min:6'],
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'businessName' => 'nombre del negocio',
            'type' => 'tipo de negocio',
            'category' => 'categoría',
            'category_other' => 'categoría',
            'phone' => 'WhatsApp',
            'address' => 'dirección',
            'schedule' => 'horario',
            'description' => 'descripción',
            'photo' => 'foto',
            'owner_name' => 'tu nombre',
            'email' => 'correo',
            'password' => 'contraseña',
        ];
    }

    public function messages(): array
    {
        return [
            'category_other.required_if' => 'Escribe la categoría de tu negocio.',
            'email.unique' => 'Ya existe una cuenta con este correo. Inicia sesión y registra tu negocio desde ahí.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'photo.image' => 'La foto debe ser una imagen (JPG o PNG).',
            'photo.max' => 'La foto no puede pesar más de 5 MB.',
        ];
    }
}
