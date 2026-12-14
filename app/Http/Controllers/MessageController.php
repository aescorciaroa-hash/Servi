<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Models\Business;
use App\Models\Message;
use Illuminate\Http\JsonResponse;

class MessageController extends Controller
{
    /**
     * Envía un mensaje de texto (cliente → negocio o negocio → cliente).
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

        // El negocio solo responde a quien ya le escribió (no puede escribirle a cualquier usuario)
        if ($isOwner && ! Message::where('business_id', $business->id)->where('sender_id', $validated['client_id'])->exists()) {
            return response()->json(['message' => 'Solo puedes responder a clientes que te hayan escrito.'], 403);
        }

        $message = Message::create([
            'sender_id' => $user->id,
            'receiver_id' => $isOwner ? $validated['client_id'] : $business->user_id,
            'business_id' => $business->id,
            'type' => 'text',
            'content' => $validated['content'],
        ]);

        return response()->json(ChatController::format($message->load('business'), $user), 201);
    }
}
