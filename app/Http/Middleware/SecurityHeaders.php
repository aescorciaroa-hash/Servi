<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad en todas las respuestas:
 * - nadie puede meter Comercity dentro de otra página (clickjacking),
 * - el navegador no "adivina" tipos de archivo,
 * - las páginas con sesión no quedan guardadas en el navegador (botón atrás tras cerrar sesión),
 * - con HTTPS, el navegador siempre usa la conexión segura.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');

        if ($request->isSecure() || str_starts_with((string) config('app.url'), 'https://')) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Páginas de alguien con sesión: no se guardan en caché (ni del navegador ni del servidor)
        if ($request->user() && str_contains((string) $headers->get('Content-Type'), 'text/html')) {
            $headers->set('Cache-Control', 'no-store, private, max-age=0');
            $headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
