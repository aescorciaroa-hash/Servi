<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Modo cliente: el dueño de un negocio navega Comercity como un cliente normal
 * (buscar, guardar favoritos, escribir a otros negocios, reseñar) con su misma cuenta.
 */
class ClientModeController extends Controller
{
    public const SESSION_KEY = 'client_mode';

    public function enter(Request $request): RedirectResponse
    {
        $request->session()->put(self::SESSION_KEY, true);

        return redirect()->route('home');
    }

    public function leave(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);
        $business = $request->user()->businesses()->orderBy('id')->first();

        return $business
            ? redirect()->route('provider.show', $business)
            : redirect()->route('business.register');
    }

    public static function active(Request $request): bool
    {
        return $request->hasSession()
            && (bool) $request->session()->get(self::SESSION_KEY)
            && (bool) $request->user()?->hasRole('provider');
    }
}
