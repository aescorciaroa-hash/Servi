<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // El frontend React espera los recursos sin la envoltura "data"
        JsonResource::withoutWrapping();

        // Correo de "¿Olvidaste tu contraseña?" en español
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Restablece tu contraseña de Comercity')
                ->greeting('¡Hola!')
                ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta.')
                ->action('Crear nueva contraseña', $url)
                ->line("Este enlace vence en {$minutes} minutos.")
                ->line('Si no pediste este cambio, puedes ignorar este correo.')
                ->salutation('Equipo Comercity');
        });
    }
}
