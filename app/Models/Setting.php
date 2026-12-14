<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::find($key)?->value ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    /**
     * Precios de referencia de lo que vende Comercity (en pesos). El administrador los
     * cambia en Ajustes; aquí están los valores iniciales.
     */
    public const PRICES = [
        'price_featured_day' => ['label' => 'Negocio destacado por 1 día', 'default' => 3000],
        'price_featured_week' => ['label' => 'Negocio destacado por 7 días', 'default' => 10000],
        'price_featured_season' => ['label' => 'Negocio destacado por temporada (30 días: fiestas, Semana Santa, vacaciones)', 'default' => 25000],
        'price_promotion' => ['label' => 'Pauta en la vitrina (24 horas)', 'default' => 10000],
        'price_seal' => ['label' => 'Sello de negocio verificado (pago único)', 'default' => 15000],
        'price_classified_feature' => ['label' => 'Destacar un clasificado (7 días)', 'default' => 3000],
        'price_job' => ['label' => 'Publicar una vacante de empleo (30 días)', 'default' => 5000],
        'price_referral' => ['label' => 'Comisión por reserva turística referida', 'default' => 10000],
    ];

    public static function price(string $key): int
    {
        return (int) static::get($key, self::PRICES[$key]['default']);
    }

    /**
     * @return array<string, int>
     */
    public static function prices(): array
    {
        return collect(self::PRICES)->mapWithKeys(fn ($price, $key) => [$key => static::price($key)])->all();
    }

    /**
     * WhatsApp de Comercity para servicios (montaje de perfil, placas QR, patrocinios).
     */
    public static function servigoWhatsapp(): string
    {
        return (string) static::get('servigo_whatsapp', '');
    }

    /**
     * Cuenta Nequi / Daviplata donde se reciben las recargas por transferencia.
     */
    public static function transferAccount(): array
    {
        return [
            'number' => (string) static::get('transfer_account_number', '3124567890'),
            'holder' => (string) static::get('transfer_account_holder', 'Comercity'),
        ];
    }

    /**
     * Enlace de WhatsApp a Comercity con un mensaje ya escrito (o null si no está configurado).
     */
    public static function servigoWhatsappUrl(string $text): ?string
    {
        $number = preg_replace('/\D+/', '', static::servigoWhatsapp());

        if (! $number) {
            return null;
        }

        if (strlen($number) === 10) {
            $number = '57'.$number;
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode($text);
    }
}
