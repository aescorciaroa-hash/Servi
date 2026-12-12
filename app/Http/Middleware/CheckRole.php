<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Permite el acceso solo a los roles indicados.
     * Uso en rutas: ->middleware('role:admin') o ->middleware('role:provider,admin')
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Debes iniciar sesión.'], 401)
                : redirect()->route('login');
        }

        $userRoleId = (int) $user->role_id;
        $userRoleName = strtolower($user->roleName());

        foreach ($roles as $role) {
            $roleLower = strtolower(trim($role));

            // Coincidencia directa con el ID o con el nombre del rol registrado en la BD
            if ((string) $userRoleId === $roleLower || $userRoleName === $roleLower) {
                return $next($request);
            }
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'No tienes permisos para acceder a esta sección.'], 403)
            : redirect()->route('home');
    }
}
