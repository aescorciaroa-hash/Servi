<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Visita al perfil o contacto con un negocio (WhatsApp, llamada, cómo llegar, reserva
 * referida desde la guía turística). Son las cifras que demuestran el valor de Comercity
 * a negocios, patrocinadores e instituciones.
 */
class ContactEvent extends Model
{
    public const UPDATED_AT = null;

    /** Tipos de contacto que se pueden registrar desde el navegador */
    public const CONTACT_TYPES = ['whatsapp', 'call', 'directions'];

    public const LABELS = [
        'view' => 'Visitas al perfil',
        'whatsapp' => 'WhatsApp',
        'call' => 'Llamadas',
        'directions' => 'Cómo llegar',
        'referral' => 'Reservas referidas',
    ];

    protected $fillable = [
        'business_id',
        'type',
        'user_id',
        'session_key',
        'referral_code',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * Contactos reales (sin contar las visitas al perfil).
     */
    public function scopeContacts($query)
    {
        return $query->where('type', '!=', 'view');
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
