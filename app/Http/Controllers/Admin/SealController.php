<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Setting;
use App\Models\WalletTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SealController extends Controller
{
    /**
     * Otorga o rechaza el sello verificado. Si se rechaza, se devuelve el valor al saldo.
     */
    public function update(Request $request, Business $business): RedirectResponse
    {
        abort_unless($business->seal_status === 'requested', 422, 'Este negocio no tiene una solicitud de sello pendiente.');

        $validated = $request->validate([
            'status' => ['required', Rule::in(['granted', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($business, $validated) {
            $granted = $validated['status'] === 'granted';

            $business->update([
                'seal_status' => $validated['status'],
                'verified' => $granted,
                'admin_notes' => $validated['notes'] ?? $business->admin_notes,
            ]);

            if (! $granted) {
                $charge = WalletTransaction::revenue()
                    ->where('concept', 'sello')
                    ->where('subject_type', $business->getMorphClass())
                    ->where('subject_id', $business->id)
                    ->latest()
                    ->first();

                $amount = $charge?->amount ?? Setting::price('price_seal');
                $charge?->update(['status' => 'rejected', 'reviewed_at' => now()]);
                $business->user()->increment('balance', $amount);
            }
        });

        return back()->with('success', $validated['status'] === 'granted'
            ? "¡Sello verificado otorgado a {$business->name}!"
            : "Sello rechazado. Se devolvió el valor al saldo de {$business->name}.");
    }
}
