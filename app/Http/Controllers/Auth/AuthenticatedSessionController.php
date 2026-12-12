<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * El login es un modal: vuelve al inicio con el modal abierto.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('home')->with('auth_modal', 'login');
    }

    /**
     * Inicia sesión y envía a cada rol a su panel.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials, true)) {
            throw ValidationException::withMessages([
                'email' => 'Error al iniciar sesión. Revisa tus credenciales.',
            ])->redirectTo(url()->previous());
        }

        $user = $request->user();

        if ($user->estado !== 'activo') {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages([
                'email' => 'Tu cuenta está inactiva. Comunícate con el administrador.',
            ])->redirectTo(url()->previous());
        }

        $request->session()->regenerate();

        return match ($user->roleName()) {
            'admin' => redirect()->route('admin.dashboard'),
            'delivery' => redirect()->route('delivery.index'),
            'provider' => ($business = $user->businesses()->orderBy('id')->first())
                ? redirect()->route('provider.show', $business)
                : redirect()->route('business.register'),
            default => redirect()->intended(url()->previous()),
        };
    }

    /**
     * Cierra la sesión. Si fue por inactividad se muestra el aviso correspondiente.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $reason = $request->input('reason') === 'inactivity' ? 'inactivity' : 'logout';

        return redirect()->route('home')->with('auth_modal', $reason);
    }
}
