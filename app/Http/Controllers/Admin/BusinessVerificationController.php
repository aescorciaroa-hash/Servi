<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateVerificationRequest;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BusinessVerificationController extends Controller
{
    /**
     * Gestión de negocios: registros pendientes y solicitudes del sello verificado (pagado).
     */
    public function index(): View
    {
        return view('admin.negocios', [
            'verifications' => Business::with(['category', 'user'])->where('verification_status', 'pending')->latest()->get(),
            'seals' => Business::with(['category', 'user'])->where('seal_status', 'requested')->latest('updated_at')->get(),
            'approved' => Business::with('category')->approved()->orderBy('name')->get(),
        ]);
    }

    /**
     * Aprueba (aparece gratis en el directorio) o rechaza el registro de un negocio.
     * El sello verificado es aparte: se paga y se revisa en "Sellos por revisar".
     */
    public function update(UpdateVerificationRequest $request, Business $business): RedirectResponse
    {
        $validated = $request->validated();

        $business->update([
            'verification_status' => $validated['status'],
            'admin_notes' => $validated['notes'] ?? $business->admin_notes,
            'response_time' => $validated['status'] === 'approved' && $business->response_time === 'Pendiente'
                ? '100% resp. (~5 min)'
                : $business->response_time,
        ]);

        return back()->with('success', $validated['status'] === 'approved'
            ? '¡Negocio aprobado! Ya aparece en el directorio.'
            : 'Solicitud de registro rechazada.');
    }
}
