<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crea (o convierte) una cuenta de super admin: dueño del sistema.
 *
 * La contraseña se toma de la variable de entorno SUPERADMIN_PASSWORD
 * (la usa el botón "Crear super admin" de GitHub Actions) o se pide
 * en la terminal sin mostrarla. Nunca se pasa como argumento.
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'servigo:super-admin
        {--name= : Nombre completo}
        {--email= : Correo con el que va a iniciar sesión}
        {--phone= : Celular (opcional)}';

    protected $description = 'Crea una cuenta de super admin (dueño del sistema)';

    public function handle(): int
    {
        $name = trim((string) ($this->option('name') ?: $this->ask('Nombre completo')));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Correo'))));
        $phone = trim((string) $this->option('phone')) ?: null;
        $password = (string) (getenv('SUPERADMIN_PASSWORD') ?: $this->secret('Contraseña (no se muestra)'));

        $validator = Validator::make(
            compact('name', 'email', 'phone', 'password'),
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:30'],
                'password' => ['required', Password::min(10)->letters()->numbers()],
            ],
            [],
            ['name' => 'nombre', 'email' => 'correo', 'phone' => 'celular', 'password' => 'contraseña'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        $existed = (bool) $user;

        $user ??= new User(['email' => $email]);
        $user->forceFill([
            'role_id' => Role::ADMIN,
            'name' => $name,
            'phone' => $phone ?? $user->phone,
            'password' => $password,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->info($existed
            ? "La cuenta {$email} ahora es super admin."
            : "Super admin creado: {$email}. Ya puede iniciar sesión.");

        return self::SUCCESS;
    }
}
