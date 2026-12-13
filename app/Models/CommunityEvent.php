<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Fiestas, ferias, reinados y torneos del municipio. Cada evento puede tener su patrocinador.
 */
class CommunityEvent extends Model
{
    protected $fillable = [
        'title',
        'description',
        'starts_at',
        'place',
        'image',
        'sponsor_name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Eventos activos que no han pasado (se muestran hasta el final del día en que empiezan).
     */
    public function scopeUpcoming($query)
    {
        return $query->where('is_active', true)->where('starts_at', '>=', today())->orderBy('starts_at');
    }
}
