<?php

namespace App\Http\Middleware;

use App\Http\Controllers\ClientModeController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * El dueño de un negocio siempre está en su panel. Las páginas de cliente
 * (inicio, mapa, turismo, clasificados, otros negocios...) solo las ve si
 * entra en "modo cliente"; si no, se le devuelve a su panel.
 */
class KeepOwnerInPanel
{
    /** Páginas pensadas para clientes (Empleos no: ahí el negocio publica y maneja sus vacantes) */
    private const CLIENT_PAGES = ['home', 'map', 'tourism.index', 'classifieds.index', 'advertise', 'provider.show', 'account'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $request->isMethod('GET')
            || ! $user?->hasRole('provider')
            || ! $request->routeIs(...self::CLIENT_PAGES)
            || $request->boolean('vista_previa') // la Vista del cliente (solo mirar) sí puede verlas
            || ClientModeController::active($request)) {
            return $next($request);
        }

        $business = $user->businesses()->orderBy('id')->first();

        // Sin negocio todavía no hay panel al cual volver; y el panel de sus propios negocios siempre abre
        $route = $request->route('business');
        if (! $business || ($request->routeIs('provider.show') && $route instanceof \App\Models\Business && $route->isOwnedBy($user))) {
            return $next($request);
        }

        return redirect()->route('provider.show', $business);
    }
}
