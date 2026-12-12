<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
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
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'terms' => ['accepted'],
            // El rol admin nunca se puede elegir desde el registro público
            'role' => ['nullable', 'string', 'in:client,provider,delivery'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'Ingresa tus nombres.',
            'last_name.required' => 'Ingresa tus apellidos.',
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe una cuenta con este correo.',
            'phone.required' => 'Ingresa tu número de teléfono.',
            'birth_date.required' => 'Selecciona tu fecha de nacimiento.',
            'birth_date.date' => 'La fecha de nacimiento no es válida.',
            'birth_date.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'birth_date.after' => 'La fecha de nacimiento no es válida.',
            'password.required' => 'Ingresa una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'terms.accepted' => 'Debes aceptar los términos de servicio y la política de tratamiento de datos.',
            'role.in' => 'El tipo de cuenta no es válido.',
        ];
    }
}
