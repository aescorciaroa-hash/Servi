<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'role_id',
    'name',
    'email',
    'password',
    'phone',
    'address',
    'birth_date',
    'vehicle',
    'plate',
    'avatar',
    'estado',
])]

#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Casts
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birth_date' => 'date',
            'password' => 'hashed',
        ];
    }

    /**
     * Nombre del rol (admin, provider, client, delivery) que usa el frontend.
     */
    public function roleName(): string
    {
        return $this->role?->nombre ?? 'client';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->roleName(), $roles, true);
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    // Rol del usuario
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    // Negocios del proveedor
    public function businesses()
    {
        return $this->hasMany(Business::class);
    }

    // Pedidos hechos como cliente
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // Pedidos asignados como domiciliario
    public function deliveryOrders()
    {
        return $this->hasMany(Order::class, 'delivery_user_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }
}
