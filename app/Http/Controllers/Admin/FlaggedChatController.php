<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FlaggedChat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FlaggedChatController extends Controller
{
    /**
     * Moderación de usuarios: chats marcados por evasión de comisiones.
     */
    public function index(): View
    {
        return view('admin.usuarios', [
            'flaggedChats' => FlaggedChat::unresolved()->orderBy('id')->get(),
        ]);
    }

    /**
     * Emite una advertencia o marca la alerta como falso positivo.
     */
    public function update(Request $request, FlaggedChat $flaggedChat): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:warned,resolved'],
        ]);

        $flaggedChat->update($validated);

        return back()->with('success', $validated['status'] === 'warned'
            ? 'Advertencia sancionatoria emitida.'
            : 'Alerta marcada como falso positivo.');
    }
}
