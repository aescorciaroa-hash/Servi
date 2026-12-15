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
    'balance',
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
            'password' => 'hashed',
            'balance' => 'integer',
        ];
    }

    /**
     * Nombre del rol (admin, provider, client) que usa el frontend.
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

    // Movimientos del saldo (recargas y compras de visibilidad)
    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    // Clasificados y empleos publicados
    public function classifieds()
    {
        return $this->hasMany(Classified::class);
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

    // Negocios guardados en favoritos
    public function favorites()
    {
        return $this->belongsToMany(Business::class, 'favorites')->withTimestamps();
    }
}
