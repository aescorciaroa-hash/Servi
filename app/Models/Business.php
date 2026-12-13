<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'name',
        'category_label',
        'type',
        'description',
        'location',
        'distance',
        'address',
        'phone',
        'rating',
        'reviews_count',
        'response_time',
        'nit',
        'owner_name',
        'document_type',
        'document_number',
        'id_front_url',
        'rut_doc_url',
        'kyc_documents',
        'verified',
        'featured_until',
        'seal_status',
        'verification_status',
        'admin_notes',
        'is_open',
        'availability_note',
        'schedule',
        'avatar',
        'cover_image',
        'image_banner',
        'highlights',
        'gallery',
        'payment_methods',
    ];

    protected function casts(): array
    {
        return [
            'verified' => 'boolean',
            'featured_until' => 'datetime',
            'is_open' => 'boolean',
            'rating' => 'decimal:2',
            'reviews_count' => 'integer',
            'highlights' => 'array',
            'gallery' => 'array',
            'payment_methods' => 'array',
            'kyc_documents' => 'array',
        ];
    }

    /**
     * Negocios aprobados por el administrador (visibles en el directorio).
     */
    public function scopeApproved($query)
    {
        return $query->where('verification_status', 'approved');
    }

    /**
     * Negocios que pagaron por aparecer primero (destacado vigente).
     */
    public function scopeFeatured($query)
    {
        return $query->where('featured_until', '>', now());
    }

    /**
     * Calificación para mostrar: "Nuevo" mientras no tenga reseñas.
     */
    public function ratingLabel(): string
    {
        return $this->reviews_count > 0 ? number_format((float) $this->rating, 1) : 'Nuevo';
    }

    public function isFeatured(): bool
    {
        return $this->featured_until !== null && $this->featured_until->isFuture();
    }

    /**
     * Número de WhatsApp en formato internacional (57 + celular) o null si no hay teléfono.
     */
    public function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);

        if ($digits === '') {
            return null;
        }

        return str_starts_with($digits, '57') && strlen($digits) > 10 ? $digits : '57'.$digits;
    }

    /**
     * Enlace de Google Maps con la dirección del negocio.
     */
    public function directionsUrl(): string
    {
        $query = trim(($this->address ?: $this->name).', '.($this->location ?: 'Yaguará').', Huila, Colombia');

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query);
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && (int) $this->user_id === $user->id;
    }

    /**
     * Texto del botón principal y la pestaña del perfil según el tipo de negocio.
     */
    public function catalogLabel(): string
    {
        if ($this->category_id === 'comidas_tipicas') {
            return 'Menú y Platos';
        }

        return $this->type === 'commerce' ? 'Catálogo de Productos' : 'Perfil de Servicios';
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function promotions()
    {
        return $this->hasMany(Promotion::class);
    }

    public function contactEvents()
    {
        return $this->hasMany(ContactEvent::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }
}
