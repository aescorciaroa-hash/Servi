<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Models\Business;
use App\Models\Deal;
use App\Models\Message;
use App\Models\Promotion;
use App\Services\Wompi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    /**
     * Envía un mensaje (cliente → negocio) o una cotización (proveedor → cliente).
     */
    public function store(StoreMessageRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $business = Business::findOrFail($validated['business_id']);
        $isOwner = $business->isOwnedBy($user);

        if ($isOwner && empty($validated['client_id'])) {
            return response()->json(['message' => 'Aún no tienes un cliente en esta conversación.'], 422);
        }

        if (! $isOwner && ! empty($validated['amount'])) {
            return response()->json(['message' => 'Solo el proveedor puede enviar cotizaciones.'], 403);
        }

        $isDeal = ! empty($validated['amount']);

        $message = Message::create([
            'sender_id' => $user->id,
            'receiver_id' => $isOwner ? $validated['client_id'] : $business->user_id,
            'business_id' => $business->id,
            'type' => $isDeal ? 'deal' : 'text',
            'content' => $validated['content'] ?? null,
            'amount' => $validated['amount'] ?? null,
            'deal_status' => $isDeal ? 'pending_payment' : null,
        ]);

        return response()->json(ChatController::format($message->load('business'), $user), 201);
    }

    /**
     * El cliente pagó la cotización con Wompi. El navegador solo envía el ID de la
     * transacción: el servidor la consulta en Wompi y únicamente si está aprobada, por
     * el monto exacto y con la referencia de esta cotización, la marca como pagada.
     */
    public function pay(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();

        abort_unless($message->type === 'deal' && (int) $message->receiver_id === $user->id, 403);

        if ($message->deal_status === 'paid') {
            return response()->json(ChatController::format($message->load('business'), $user));
        }

        $validated = $request->validate([
            'transaction_id' => ['required', 'string', 'max:100'],
        ], [
            'transaction_id.required' => 'No recibimos la transacción de Wompi. Intenta pagar de nuevo.',
        ]);

        $transactionId = $validated['transaction_id'];
        $alreadyUsed = Message::where('payment_transaction_id', $transactionId)->exists()
            || Promotion::where('transaction_id', $transactionId)->exists();

        if ($alreadyUsed || ! Wompi::isApproved($transactionId, (int) round($message->amount * 100), self::paymentReference($message))) {
            return response()->json(['message' => 'No pudimos confirmar el pago con Wompi. Si se te descontó el dinero, comunícate con el negocio.'], 422);
        }

        DB::transaction(function () use ($message, $user, $transactionId) {
            $message->update(['deal_status' => 'paid', 'payment_transaction_id' => $transactionId]);

            Deal::register([
                'conversation_id' => 'chat_'.$message->business_id.'_'.$user->id,
                'business_id' => $message->business_id,
                'provider_name' => $message->business->name,
                'consumer_name' => $user->name,
                'title' => 'Servicio Acordado en Chat',
                'amount' => $message->amount,
                'municipality' => $message->business->location ?? 'Yaguará',
            ]);
        });

        return response()->json(ChatController::format($message->load('business'), $user));
    }

    /**
     * Prefijo de referencia Wompi propio de cada cotización (evita pagar una con el pago de otra).
     */
    public static function paymentReference(Message $message): string
    {
        return 'SG-MSG-'.$message->id.'-';
    }
}
