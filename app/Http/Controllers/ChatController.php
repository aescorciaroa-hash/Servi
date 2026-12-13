<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * Chat entre un cliente y un prestador de servicios (con cotizaciones y pago Wompi).
     */
    public function show(Request $request): View
    {
        $user = $request->user();
        $isProvider = $user->hasRole('provider');

        $business = $request->filled('business')
            ? Business::find($request->query('business'))
            : ($isProvider ? $user->businesses()->orderBy('id')->first() : null);

        // El proveedor conversa con el cliente indicado o con el último que le escribió
        $client = null;
        if ($isProvider && $business) {
            $client = $request->filled('client')
                ? User::find($request->query('client'))
                : Message::where('business_id', $business->id)->where('receiver_id', $user->id)->latest()->first()?->sender;
        }

        return view('chat', [
            'business' => $business,
            'client' => $client,
            'isProvider' => $isProvider,
            'messages' => $this->conversation($user, $business, $client),
        ]);
    }

    private function conversation(User $user, ?Business $business, ?User $client): Collection
    {
        if (! $business) {
            return collect();
        }

        $clientId = $user->hasRole('provider') ? $client?->id : $user->id;

        if (! $clientId) {
            return collect();
        }

        return Message::where('business_id', $business->id)
            ->where(fn ($q) => $q->where('sender_id', $clientId)->orWhere('receiver_id', $clientId))
            ->oldest()
            ->get()
            ->map(fn (Message $message) => self::format($message, $user));
    }

    /**
     * Formato de un mensaje para la vista del chat.
     */
    public static function format(Message $message, User $viewer): array
    {
        $senderIsProvider = $message->business && (int) $message->business->user_id === (int) $message->sender_id;

        return [
            'id' => $message->id,
            'text' => $message->content,
            'sender' => $senderIsProvider ? 'provider' : 'client',
            'isDeal' => $message->type === 'deal',
            'status' => $message->deal_status,
            'amount' => $message->amount,
            'paymentReference' => $message->type === 'deal' ? MessageController::paymentReference($message) : null,
            'commission' => $message->amount ? round($message->amount * 0.05) : null,
            'time' => $message->created_at->format('h:i a'),
        ];
    }
}
