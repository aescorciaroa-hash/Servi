<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Models\Business;
use App\Models\Deal;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
     * El cliente pagó la cotización con Wompi: se marca pagada y se registra el trato.
     */
    public function pay(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();

        abort_unless($message->type === 'deal' && (int) $message->receiver_id === $user->id, 403);

        if ($message->deal_status !== 'paid') {
            $message->update(['deal_status' => 'paid']);

            Deal::register([
                'conversation_id' => 'chat_'.$message->business_id.'_'.$user->id,
                'business_id' => $message->business_id,
                'provider_name' => $message->business->name,
                'consumer_name' => $user->name,
                'title' => 'Servicio Acordado en Chat',
                'amount' => $message->amount,
                'municipality' => $message->business->location ?? 'Yaguará',
            ]);
        }

        return response()->json(ChatController::format($message->load('business'), $user));
    }
}
