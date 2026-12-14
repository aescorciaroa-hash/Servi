<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateVerificationRequest;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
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
            'approved' => Business::with(['category', 'user'])->approved()->latest()->get(),
            'totals' => Business::query()->selectRaw('verification_status, count(*) as total')
                ->groupBy('verification_status')->pluck('total', 'verification_status'),
            // Cuentas de negocio que no tienen ningún negocio guardado (registro incompleto)
            'withoutBusiness' => User::where('role_id', Role::PROVIDER)->doesntHave('businesses')->latest()->get(),
            'hidden' => Business::with(['category', 'user'])->where('verification_status', 'rejected')->latest('updated_at')->get(),
        ]);
    }

    /**
     * Publica (aparece gratis en el directorio) u oculta un negocio. Los registros nuevos
     * se publican solos; el admin oculta los que tengan datos falsos o no sean de Yaguará.
     * El sello verificado es aparte: se paga y se revisa en "Sellos por revisar".
     */
    public function update(UpdateVerificationRequest $request, Business $business): RedirectResponse
    {
        $validated = $request->validated();

        $business->update([
            'verification_status' => $validated['status'],
            'admin_notes' => $validated['notes'] ?? $business->admin_notes,
        ]);

        return back()->with('success', $validated['status'] === 'approved'
            ? '¡Listo! El negocio aparece en el directorio.'
            : 'Negocio oculto del directorio.');
    }
}
