<?php

namespace App\Http\Controllers\Provider;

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

        return back()->with('success', "¡Listo! {$business->name} está destacado hasta el ".$business->featured_until->format('d/m/Y h:i a').'.');
    }

    /**
     * Sello verificado (pago único): se cobra y el administrador revisa los documentos.
     */
    public function seal(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeOwner($request, $business);

        if ($business->verified || $business->seal_status === 'requested') {
            return back()->with('success', $business->verified ? 'Tu negocio ya tiene el sello verificado.' : 'Tu solicitud de sello ya está en revisión.');
        }

        Wallet::charge($request->user(), Setting::price('price_seal'), 'sello', "Sello verificado · {$business->name}", $business);
        $business->update(['seal_status' => 'requested']);

        return back()->with('success', 'Solicitud de sello enviada. Revisaremos tus documentos y te avisaremos.');
    }

    private function authorizeOwner(Request $request, Business $business): void
    {
        abort_unless($business->isOwnedBy($request->user()), 403);
    }
}
