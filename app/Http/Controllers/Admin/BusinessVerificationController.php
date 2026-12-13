<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateVerificationRequest;
use App\Models\Business;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BusinessVerificationController extends Controller
{
    /**
     * Gestión de negocios: solicitudes de registro pendientes de verificación.
     */
    public function index(): View
    {
        return view('admin.negocios', [
            'verifications' => Business::with(['category', 'user'])->where('verification_status', 'pending')->latest()->get(),
            // Pautas pagadas por transferencia que esperan la revisión del comprobante
            'pendingPromotions' => Promotion::with('business')->where('status', 'pending')->latest()->get(),
        ]);
    }

    /**
     * Aprueba (aparece en el directorio con el sello verificado) o rechaza un negocio.
     */
    public function update(UpdateVerificationRequest $request, Business $business): RedirectResponse
    {
        $validated = $request->validated();

        $business->update([
            'verification_status' => $validated['status'],
            'verified' => $validated['status'] === 'approved',
            'admin_notes' => $validated['notes'] ?? $business->admin_notes,
            'response_time' => $validated['status'] === 'approved' && $business->response_time === 'Pendiente'
                ? '100% resp. (~5 min)'
                : $business->response_time,
        ]);

        return back()->with('success', $validated['status'] === 'approved'
            ? '¡Negocio verificado con éxito!'
            : 'Solicitud de registro rechazada.');
    }
}
