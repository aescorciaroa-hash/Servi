<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Deal extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'conversation_id',
        'business_id',
        'order_id',
        'provider_name',
        'consumer_name',
        'title',
        'amount',
        'commission_rate',
        'commission_amount',
        'status',
        'municipality',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'commission_rate' => 'float',
            'commission_amount' => 'float',
        ];
    }

    /**
     * Registra un trato cerrado calculando la comisión configurada por el admin.
     */
    public static function register(array $attributes): self
    {
        $rate = Setting::commissionRate();

        return static::create($attributes + [
            'code' => 'deal_'.now()->format('YmdHis').'_'.random_int(100, 999),
            'commission_rate' => $rate,
            'commission_amount' => round($attributes['amount'] * $rate, 2),
            'status' => 'confirmed',
        ]);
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

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
