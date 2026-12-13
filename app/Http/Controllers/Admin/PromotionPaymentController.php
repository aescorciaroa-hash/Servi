<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PromotionController;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PromotionPaymentController extends Controller
{
    /**
     * El administrador revisa el comprobante de una pauta pagada por Nequi/Daviplata:
     * al aprobarla empieza a correr su vigencia de 24 horas.
     */
    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
        ]);

        if ($promotion->status !== 'pending') {
            return back()->with('success', 'Esta pauta ya fue revisada.');
        }

        if ($validated['status'] === 'approved') {
            $promotion->update([
                'status' => 'active',
                'starts_at' => now(),
                'expires_at' => now()->addHours(PromotionController::DURATION_HOURS),
            ]);

            return back()->with('success', 'Pago verificado: la promoción ya está publicada.');
        }

        $promotion->update(['status' => 'rejected']);

        return back()->with('success', 'Pago rechazado: la promoción no se publicará.');
    }
}
