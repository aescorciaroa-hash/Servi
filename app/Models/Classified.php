<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Clasificado (motos, arriendos, lotes...) o vacante de empleo. Publicar un clasificado
 * es gratis y destacarlo se paga con saldo; publicar un empleo tiene un valor pequeño.
 */
class Classified extends Model
{
    public const CLASSIFIED = 'classified';

    public const JOB = 'job';

    public const CLASSIFIED_CATEGORIES = [
        'motos' => 'Motos y vehículos',
        'arriendos' => 'Arriendos',
        'lotes' => 'Lotes y fincas',
        'animales' => 'Animales',
        'cosechas' => 'Cosechas y campo',
        'hogar' => 'Hogar y electrodomésticos',
        'otros' => 'Otros',
    ];

    public const JOB_CATEGORIES = [
        'comercio' => 'Comercio y ventas',
        'restaurantes' => 'Restaurantes y cocina',
        'campo' => 'Campo y agricultura',
        'construccion' => 'Construcción',
        'oficios' => 'Oficios y servicios',
        'oficina' => 'Oficina y administración',
        'otros' => 'Otros',
    ];

    /** Días que dura publicado un anuncio */
    public const DAYS_ACTIVE = 30;

    protected $fillable = [
        'user_id',
        'kind',
        'category',
        'title',
        'description',
        'price',
        'salary',
        'phone',
        'image',
        'featured_until',
        'expires_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'featured_until' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public static function categoriesFor(string $kind): array
    {
        return $kind === self::JOB ? self::JOB_CATEGORIES : self::CLASSIFIED_CATEGORIES;
    }

    public function scopeVisible($query)
    {
        return $query->where('status', 'active')->where('expires_at', '>', now());
    }

    public function isFeatured(): bool
    {
        return $this->featured_until !== null && $this->featured_until->isFuture();
    }

    public function categoryLabel(): string
    {
        return self::categoriesFor($this->kind)[$this->category] ?? ucfirst($this->category);
    }

    public function whatsappUrl(): string
    {
        $digits = preg_replace('/\D+/', '', $this->phone);
        $number = str_starts_with($digits, '57') && strlen($digits) > 10 ? $digits : '57'.$digits;
        $text = ($this->kind === self::JOB ? 'Hola, vi la vacante "' : 'Hola, vi tu anuncio "').$this->title.'" en Comercity.';

        return 'https://wa.me/'.$number.'?text='.rawurlencode($text);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
