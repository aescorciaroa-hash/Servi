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

    public function deals()
    {
        return $this->hasMany(Deal::class);
    }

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

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }
}
