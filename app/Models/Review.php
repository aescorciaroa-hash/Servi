<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'user_id',
        'author_name',
        'author_avatar',
        'rating',
        'comment',
        'likes',
        'verified_purchase',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'likes' => 'integer',
            'verified_purchase' => 'boolean',
        ];
    }

    public function authorName(): string
    {
        return $this->user?->name ?? $this->author_name ?? 'Cliente Verificado';
    }

    public function authorAvatar(): string
    {
        return $this->author_avatar
            ?? $this->user?->avatar
            ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=120';
    }

    /**
     * Fecha relativa como se muestra en el perfil: "Justo ahora", "Hoy", "Ayer", "Hace 2 semanas"...
     */
    public function dateLabel(): string
    {
        $created = $this->created_at;

        if ($created === null || $created->diffInMinutes(now()) < 60) {
            return 'Justo ahora';
        }

        $days = (int) floor($created->diffInDays(now()));

        return match (true) {
            $days === 0 => 'Hoy',
            $days === 1 => 'Ayer',
            $days < 7 => "Hace {$days} días",
            $days < 14 => 'Hace 1 semana',
            $days < 30 => 'Hace '.intdiv($days, 7).' semanas',
            $days < 60 => 'Hace 1 mes',
            default => 'Hace '.intdiv($days, 30).' meses',
        };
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

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
