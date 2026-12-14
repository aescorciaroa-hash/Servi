<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Setting;
use App\Services\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Lo que el negocio compra con su saldo para tener más visibilidad.
 */
class FeatureController extends Controller
{
    /** Planes de destacado: clave de precio y días */
    public const PLANS = [
        'day' => ['price' => 'price_featured_day', 'days' => 1, 'label' => '1 día'],
        'week' => ['price' => 'price_featured_week', 'days' => 7, 'label' => '7 días'],
        'season' => ['price' => 'price_featured_season', 'days' => 30, 'label' => 'temporada (30 días)'],
    ];

    /**
     * Destacado: el negocio sale primero en el directorio y en su categoría.
     * Si ya está destacado, los días se suman a los que le quedan.
     */
    public function feature(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeOwner($request, $business);
        abort_unless($business->verification_status === 'approved', 403, 'Tu negocio debe estar aprobado para destacarlo.');

        $validated = $request->validate(['plan' => ['required', Rule::in(array_keys(self::PLANS))]]);
        $plan = self::PLANS[$validated['plan']];

        Wallet::charge(
            $request->user(),
            Setting::price($plan['price']),
            'destacado',
            "Destacado por {$plan['label']} · {$business->name}",
            $business,
        );

        $from = $business->isFeatured() ? $business->featured_until : now();
        $business->update(['featured_until' => $from->copy()->addDays($plan['days'])]);

        return $this->toPanel($business)->with('success', "¡Listo! {$business->name} está destacado hasta el ".$business->featured_until->format('d/m/Y h:i a').'.');
    }

    /**
     * Sello verificado (pago único): se cobra y el administrador revisa los documentos.
     */
    public function seal(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeOwner($request, $business);

        if ($business->verified || $business->seal_status === 'requested') {
            return $this->toPanel($business)->with('success', $business->verified ? 'Tu negocio ya tiene el sello verificado.' : 'Tu solicitud de sello ya está en revisión.');
        }

        // Los documentos solo se piden para el sello (el registro en el directorio no los necesita)
        $validated = $request->validate([
            'id_document' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
            'rut' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
            'document_number' => ['required', 'string', 'max:50'],
        ], [
            'id_document.required' => 'Sube una foto o PDF de tu cédula.',
            'document_number.required' => 'Escribe tu número de cédula o NIT.',
        ], ['id_document' => 'cédula', 'rut' => 'RUT', 'document_number' => 'número de documento']);

        // Primero se cobra (si no alcanza el saldo, no se guardan archivos)
        Wallet::charge($request->user(), Setting::price('price_seal'), 'sello', "Sello verificado · {$business->name}", $business);

        $documents = array_filter([
            'id_document' => \App\Support\SafeUpload::privateDocument($request->file('id_document'), 'cedula'),
            'rut' => $request->hasFile('rut') ? \App\Support\SafeUpload::privateDocument($request->file('rut'), 'rut') : null,
        ]);

        $business->update([
            'seal_status' => 'requested',
            'document_type' => 'Cédula / NIT',
            'document_number' => $validated['document_number'],
            'nit' => $validated['document_number'],
            'id_front_url' => $documents['id_document'],
            'rut_doc_url' => $documents['rut'] ?? null,
            'kyc_documents' => $documents,
        ]);

        return $this->toPanel($business)->with('success', 'Solicitud de sello enviada. Revisaremos tus documentos y te avisaremos.');
    }

    private function toPanel(Business $business): RedirectResponse
    {
        return redirect()->route('provider.show', ['business' => $business, 'panel' => 'visibility']);
    }

    private function authorizeOwner(Request $request, Business $business): void
    {
        abort_unless($business->isOwnedBy($request->user()), 403);
    }
}
