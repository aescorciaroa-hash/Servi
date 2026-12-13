<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'user_id',
        'business_id',
        'delivery_user_id',
        'customer_name',
        'customer_phone',
        'customer_address',
        'notes',
        'delivery_mode',
        'distance_km',
        'payment_method',
        'payment_status',
        'voucher_url',
        'invoice_number',
        'cufe',
        'subtotal',
        'delivery_fee',
        'total_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float',
            'delivery_fee' => 'float',
            'total_amount' => 'float',
            'distance_km' => 'float',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    // Cliente que hizo el pedido
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    // Domiciliario asignado
    public function deliveryUser()
    {
        return $this->belongsTo(User::class, 'delivery_user_id');
    }

    public function deals()
    {
        return $this->hasMany(Deal::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
