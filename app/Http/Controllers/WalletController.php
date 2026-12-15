<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use App\Models\Setting;
use App\Models\WalletTransaction;
use App\Services\Wallet;
use App\Services\Wompi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Saldo prepagado: el usuario recarga cuando quiere (sin mensualidades) y con ese saldo
 * paga destacados, pautas, sello verificado, clasificados destacados y empleos.
 */
class WalletController extends Controller
{
    public const MIN_RECHARGE = 10000;

    public const MAX_RECHARGE = 2000000;

    /** Mínimo de la pasarela cuando se paga directamente una compra (destacado, pauta…) */
    public const MIN_PURCHASE = 1500;

    /** Montos sugeridos en la pantalla de recarga */
    public const SUGGESTED = [10000, 20000, 50000, 100000];

    /** Métodos de la pasarela que se pueden simular en modo de pruebas */
    public const SIMULATED_METHODS = [
        'card' => 'Tarjeta',
        'pse' => 'PSE',
        'nequi_push' => 'Nequi',
        'bancolombia' => 'Botón Bancolombia',
        'daviplata_otp' => 'Daviplata',
        'efecty' => 'Efecty',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('wallet.index', [
            'balance' => $user->balance,
            'transactions' => $user->walletTransactions()->latest()->limit(30)->get(),
            'prices' => Setting::prices(),
            'suggested' => self::SUGGESTED,
            'minRecharge' => self::MIN_RECHARGE,
            'account' => Setting::transferAccount(),
        ]);
    }

    /**
     * Recarga de saldo.
     * - Wompi: el servidor consulta la transacción y abona el saldo solo si está aprobada.
     * - Nequi / Daviplata: se guarda el comprobante y el administrador la aprueba.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $min = $request->filled('concept') && $request->input('payment_method') === 'wompi' ? self::MIN_PURCHASE : self::MIN_RECHARGE;

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:'.$min, 'max:'.self::MAX_RECHARGE],
            'payment_method' => ['required', Rule::in(['wompi', 'nequi', 'daviplata'])],
            'transaction_id' => ['required_if:payment_method,wompi', 'nullable', 'string', 'max:100'],
            'voucher' => ['required_unless:payment_method,wompi', 'nullable', 'image', 'max:5120'],
        ], [
            'amount.min' => 'La recarga mínima es de $'.number_format($min, 0, ',', '.').'.',
            'transaction_id.required_if' => 'No recibimos la transacción de Wompi. Intenta pagar de nuevo.',
            'voucher.required_unless' => 'Adjunta la captura del comprobante de tu transferencia.',
            'voucher.image' => 'El comprobante debe ser una imagen (captura de pantalla).',
        ]);

        $amount = (int) $validated['amount'];

        if ($validated['payment_method'] === 'wompi') {
            $transactionId = $validated['transaction_id'];
            $alreadyUsed = WalletTransaction::where('transaction_id', $transactionId)->exists()
                || Promotion::where('transaction_id', $transactionId)->exists();

            if ($alreadyUsed || ! Wompi::isApproved($transactionId, $amount * 100, self::referencePrefix($user->id))) {
                throw ValidationException::withMessages([
                    'payment' => 'No pudimos confirmar el pago con Wompi. Si se te descontó el dinero, escríbenos y lo revisamos.',
                ]);
            }

            $recharge = $user->walletTransactions()->create([
                'type' => WalletTransaction::RECHARGE,
                'concept' => 'recarga',
                'description' => 'Recarga con Wompi',
                'amount' => $amount,
                'status' => 'pending',
                'payment_method' => 'wompi',
                'transaction_id' => $transactionId,
            ]);
            Wallet::credit($recharge);

            if ($request->expectsJson()) {
                return response()->json(['status' => 'APPROVED', 'reference' => $transactionId, 'balance' => $user->fresh()->balance]);
            }

            return redirect()->route('wallet.index')->with('success', '¡Recarga aprobada! Ya tienes $'.number_format($user->fresh()->balance, 0, ',', '.').' de saldo.');
        }

        $voucherUrl = \App\Support\SafeUpload::privateDocument($request->file('voucher'), 'comprobante');

        $user->walletTransactions()->create([
            'type' => WalletTransaction::RECHARGE,
            'concept' => 'recarga',
            'description' => 'Recarga por '.ucfirst($validated['payment_method']),
            'amount' => $amount,
            'status' => 'pending',
            'payment_method' => $validated['payment_method'],
            'voucher' => $voucherUrl,
        ]);

        return redirect()->route('wallet.index')->with('success', 'Recibimos tu comprobante. El saldo se abonará apenas verifiquemos la transferencia.');
    }

    /**
     * Pago simulado de la pasarela (solo con llave de pruebas). Recrea el resultado de una
     * transacción real: aprobada abona el saldo; rechazada queda en el historial sin abonar.
     * Nunca recibe datos de tarjetas ni cuentas reales.
     */
    public function simulate(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless(Wompi::isSandbox(), 404);

        $user = $request->user();
        $isPurchase = $request->filled('concept') && $request->input('concept') !== 'Recarga de saldo';
        $min = $isPurchase ? self::MIN_PURCHASE : self::MIN_RECHARGE;
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:'.$min, 'max:'.self::MAX_RECHARGE],
            'method' => ['required', Rule::in(array_keys(self::SIMULATED_METHODS))],
            'outcome' => ['required', Rule::in(['approved', 'declined', 'pending'])],
            'detail' => ['nullable', 'string', 'max:60'],
            'concept' => ['nullable', 'string', 'max:80'],
        ], [
            'amount.min' => 'El pago mínimo es de $'.number_format($min, 0, ',', '.').'.',
        ]);

        $amount = (int) $validated['amount'];
        $label = self::SIMULATED_METHODS[$validated['method']];
        $detail = trim((string) preg_replace('/[^\pL\pN •·*\-]/u', '', (string) ($validated['detail'] ?? '')));
        $approved = $validated['outcome'] === 'approved';
        // Efecty queda pendiente hasta que se pague en el punto (el admin lo confirma)
        $pending = $validated['outcome'] === 'pending' && $validated['method'] === 'efecty';
        if ($validated['outcome'] === 'pending' && ! $pending) {
            throw ValidationException::withMessages(['outcome' => 'Resultado no válido.']);
        }
        $concept = trim((string) preg_replace('/[^\pL\pN .·:\-]/u', '', (string) ($validated['concept'] ?? '')));
        $what = $concept !== '' && $concept !== 'Recarga de saldo' ? 'Recarga para '.mb_strtolower(mb_substr($concept, 0, 1)).mb_substr($concept, 1) : 'Recarga';

        $recharge = $user->walletTransactions()->create([
            'type' => WalletTransaction::RECHARGE,
            'concept' => 'recarga',
            'description' => $what.' con '.$label.($detail !== '' ? ' · '.$detail : ''),
            'amount' => $amount,
            'status' => $approved || $pending ? 'pending' : 'rejected',
            'payment_method' => 'sim_'.$validated['method'],
            'transaction_id' => random_int(10000, 99999).'-'.now()->timestamp.'-'.random_int(10000, 99999),
        ]);

        if ($approved) {
            Wallet::credit($recharge);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $approved ? 'APPROVED' : ($pending ? 'PENDING' : 'DECLINED'),
                'reference' => $recharge->transaction_id,
                'balance' => $user->fresh()->balance,
                'date' => $recharge->created_at->format('d/m/Y h:i a'),
            ]);
        }

        if ($pending) {
            return redirect()->route('wallet.index')->with('success', 'Tu código de pago Efecty está listo. El saldo se abona cuando pagues en el punto.');
        }

        if (! $approved) {
            return redirect()->route('wallet.index')->withErrors([
                'payment' => 'Pago rechazado por la entidad ('.$label.'). No se realizó ningún cobro.',
            ]);
        }

        return redirect()->route('wallet.index')->with('success', '¡Pago aprobado con '.$label.'! Ya tienes $'.number_format($user->fresh()->balance, 0, ',', '.').' de saldo.');
    }

    /**
     * Prefijo de referencia Wompi de las recargas de cada usuario.
     */
    public static function referencePrefix(int $userId): string
    {
        return 'SG-REC-'.$userId.'-';
    }
}
