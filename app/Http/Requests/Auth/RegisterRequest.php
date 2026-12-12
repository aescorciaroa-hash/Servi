<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Bolsa de errores propia para reabrir el modal en la pestaña "Registrarse".
     */
    protected $errorBag = 'register';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            // El rol admin nunca se puede elegir desde el registro público
            'role' => ['nullable', 'string', 'in:client,provider,delivery'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'vehicle' => ['nullable', 'string', 'max:100'],
            'plate' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Ya existe una cuenta con este correo.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
        ];
    }
}
