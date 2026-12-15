<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Movimiento del saldo de un usuario: una recarga (entra dinero) o una compra de
 * visibilidad en Comercity (sale dinero). Las recargas por transferencia quedan
 * pendientes hasta que el administrador revisa el comprobante.
 */
class WalletTransaction extends Model
{
    public const RECHARGE = 'recharge';

    public const CHARGE = 'charge';

    /** Nombre visible de cada concepto de ingreso */
    public const CONCEPTS = [
        'recarga' => 'Recarga de saldo',
        'destacado' => 'Negocio destacado',
        'pauta' => 'Pauta en la vitrina',
        'sello' => 'Sello verificado',
        'clasificado' => 'Clasificado destacado',
        'empleo' => 'Publicación de empleo',
    ];

    protected $fillable = [
        'user_id',
        'type',
        'concept',
        'description',
        'amount',
        'status',
        'payment_method',
        'transaction_id',
        'voucher',
        'subject_type',
        'subject_id',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Compras de visibilidad ya cobradas: son los ingresos de Comercity.
     */
    public function scopeRevenue($query)
    {
        return $query->where('type', self::CHARGE)->where('status', 'approved');
    }

    public function scopePendingRecharges($query)
    {
        return $query->where('type', self::RECHARGE)->where('status', 'pending');
    }

    /**
     * Nombre legible del método de pago (para el admin; los simulados del sandbox llevan "(simulado)").
     */
    public function paymentLabel(): string
    {
        $method = (string) $this->payment_method;

        if (str_starts_with($method, 'sim_')) {
            $name = \App\Http\Controllers\WalletController::SIMULATED_METHODS[substr($method, 4)] ?? 'Pasarela';

            return $name.' (simulado)';
        }

        return ucfirst($method);
    }

    public function conceptLabel(): string
    {
        return self::CONCEPTS[$this->concept] ?? ucfirst($this->concept);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subject()
    {
        return $this->morphTo();
    }
}
