<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    // La llave primaria es un slug de texto (ej: comidas_rapidas)
    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'label',
        'icon',
        'is_tourism',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'is_tourism' => 'boolean',
        ];
    }

    /**
     * Categorías que aparecen en la guía turística.
     */
    public function scopeTourism($query)
    {
        return $query->where('is_tourism', true);
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function businesses()
    {
        return $this->hasMany(Business::class);
    }

    public function sponsors()
    {
        return $this->hasMany(Sponsor::class);
    }
}
