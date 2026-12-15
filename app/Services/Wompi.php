<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Consulta en Wompi el estado real de una transacción. El navegador solo envía el ID;
 * el servidor confirma que esté aprobada, que el monto sea el esperado y que la
 * referencia corresponda a lo que se está pagando.
 */
class Wompi
{
    public static function publicKey(): string
    {
        return (string) config('services.wompi.public_key');
    }

    /**
     * true mientras la llave sea de pruebas (sandbox): ahí se permiten los pagos simulados.
     * Con una llave pub_prod_ los pagos simulados desaparecen automáticamente.
     */
    public static function isSandbox(): bool
    {
        return ! Str::startsWith(self::publicKey(), 'pub_prod_');
    }

    public static function baseUrl(): string
    {
        return Str::startsWith(self::publicKey(), 'pub_prod_')
            ? 'https://production.wompi.co/v1'
            : 'https://sandbox.wompi.co/v1';
    }

    /**
     * true solo si la transacción existe, está APPROVED, en COP, por el monto exacto
     * y con una referencia que empieza por el prefijo indicado.
     */
    public static function isApproved(string $transactionId, int $amountInCents, string $referencePrefix): bool
    {
        try {
            $response = Http::timeout(10)->acceptJson()
                ->get(self::baseUrl().'/transactions/'.rawurlencode($transactionId));
        } catch (Throwable) {
            return false;
        }

        if (! $response->successful()) {
            return false;
        }

        $transaction = $response->json('data') ?? [];

        return ($transaction['status'] ?? null) === 'APPROVED'
            && ($transaction['currency'] ?? null) === 'COP'
            && (int) ($transaction['amount_in_cents'] ?? 0) === $amountInCents
            && Str::startsWith((string) ($transaction['reference'] ?? ''), $referencePrefix);
    }
}
