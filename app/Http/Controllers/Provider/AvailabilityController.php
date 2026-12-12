<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    /**
     * Abre/cierra el negocio por hoy o guarda el aviso para los clientes.
     */
    public function update(Request $request, Business $business): JsonResponse
    {
        abort_unless($business->isOwnedBy($request->user()), 403);

        $validated = $request->validate([
            'is_open' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if (array_key_exists('is_open', $validated)) {
            $business->is_open = $validated['is_open'];

            // Mensaje por defecto al cambiar el estado (igual que antes en el frontend)
            if (! array_key_exists('note', $validated)) {
                $business->availability_note = $business->is_open
                    ? 'Abierto y recibiendo pedidos normalmente'
                    : 'No disponible por hoy. Volveremos pronto a recibir pedidos.';
            }
        }

        if (array_key_exists('note', $validated)) {
            $business->availability_note = $validated['note']
                ?: ($business->is_open ? 'Abierto y recibiendo pedidos' : 'No disponible hoy');
        }

        $business->save();

        return response()->json([
            'isOpen' => $business->is_open,
            'note' => $business->availability_note,
        ]);
    }
}
