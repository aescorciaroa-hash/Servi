<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Patrocinador pagado por contrato: banner en la portada, patrocinio de una categoría
 * del directorio o aliado institucional (Alcaldía, Gobernación, Cámara de Comercio).
 */
class Sponsor extends Model
{
    public const PLACEMENTS = [
        'home' => 'Banner de la portada',
        'category' => 'Patrocinio de categoría',
        'ally' => 'Aliado institucional',
    ];

    protected $fillable = [
        'name',
        'tagline',
        'image',
        'url',
        'placement',
        'category_id',
        'starts_on',
        'ends_on',
        'monthly_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'monthly_amount' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Patrocinios activos y dentro de las fechas del contrato.
     */
    public function scopeCurrent($query)
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->whereDate('starts_on', '<=', $today)
            ->whereDate('ends_on', '>=', $today);
    }

    public function isCurrent(): bool
    {
        return $this->is_active && $this->starts_on->lte(today()) && $this->ends_on->gte(today());
    }

    public function placementLabel(): string
    {
        return self::PLACEMENTS[$this->placement] ?? $this->placement;
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
