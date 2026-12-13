<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'plan',
        'display_name',
        'title',
        'description',
        'image',
        'promo_type',
        'price',
        'discount_percentage',
        'category_icon',
        'color',
        'border',
        'days_left',
        'amount',
        'duration_hours',
        'status',
        'starts_at',
        'expires_at',
        'payment_method',
        'payment_reference',
        'transaction_id',
        'payment_voucher',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'price' => 'float',
            'discount_percentage' => 'integer',
            'days_left' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Pautas pagadas que siguen dentro de sus 24 horas de vigencia.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function hoursLeft(): int
    {
        return max(0, $this->duration_hours - (int) floor($this->starts_at?->diffInHours(now()) ?? 0));
    }

    /**
     * Datos para el frontend (tarjetas del Home, banner y chat).
     */
    public function toCard(): array
    {
        return [
            'id' => 'promo-'.$this->id,
            'providerId' => (string) $this->business_id,
            'providerName' => $this->display_name,
            'categoryIcon' => $this->category_icon,
            'title' => $this->title,
            'description' => $this->description,
            'image' => $this->image,
            'promoType' => $this->promo_type,
            'price' => $this->price,
            'discountPercentage' => $this->discount_percentage,
            'daysLeft' => $this->days_left,
            'hoursLeft' => $this->hoursLeft(),
            'color' => $this->color,
            'border' => $this->border,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
