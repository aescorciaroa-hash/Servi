<?php

namespace App\Services;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saldo prepagado de Comercity. Los usuarios recargan cuando quieren y gastan el saldo
 * en visibilidad (destacados, pautas, sello, clasificados, empleos). No hay mensualidades.
 */
class Wallet
{
    /**
     * Cobra del saldo dentro de una transacción. Si no alcanza, lanza un error de validación
     * con el mensaje para el usuario y no cobra nada.
     */
    public static function charge(User $user, int $amount, string $concept, string $description, ?Model $subject = null): WalletTransaction
    {
        return DB::transaction(function () use ($user, $amount, $concept, $description, $subject) {
            $locked = User::whereKey($user->id)->lockForUpdate()->first();

            if ($locked->balance < $amount) {
                throw ValidationException::withMessages([
                    'balance' => 'Tu saldo no alcanza: tienes $'.number_format($locked->balance, 0, ',', '.')
                        .' y necesitas $'.number_format($amount, 0, ',', '.').'. Recarga tu saldo para continuar.',
                ]);
            }

            $locked->decrement('balance', $amount);
            $user->balance = $locked->balance;

            return $user->walletTransactions()->create([
                'type' => WalletTransaction::CHARGE,
                'concept' => $concept,
                'description' => $description,
                'amount' => $amount,
                'status' => 'approved',
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
            ]);
        });
    }

    /**
     * Abona una recarga aprobada al saldo del usuario.
     */
    public static function credit(WalletTransaction $recharge): void
    {
        DB::transaction(function () use ($recharge) {
            $recharge->update(['status' => 'approved', 'reviewed_at' => now()]);
            User::whereKey($recharge->user_id)->increment('balance', $recharge->amount);
        });
    }
}
