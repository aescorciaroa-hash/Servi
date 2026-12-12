<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Página de inicio de sesión.
     */
    public function create(Request $request): View
    {
        self::rememberIntendedUrl($request);

        return view('auth.login');
    }

    /**
     * Inicia sesión y envía a cada rol a su panel.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Correo o contraseña incorrectos. Revisa tus credenciales.',
            ]);
        }

        $user = $request->user();

        if ($user->estado !== 'activo') {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages([
                'email' => 'Tu cuenta está inactiva. Comunícate con el administrador.',
            ]);
        }

        $request->session()->regenerate();

        return match ($user->roleName()) {
            'admin' => redirect()->route('admin.dashboard'),
            'delivery' => redirect()->route('delivery.index'),
            'provider' => ($business = $user->businesses()->orderBy('id')->first())
                ? redirect()->route('provider.show', $business)
                : redirect()->route('business.register'),
            default => redirect()->intended(route('home')),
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

        if ($request->input('reason') === 'inactivity') {
            return redirect()->route('login')->with('auth_notice', 'inactivity');
        }

        return redirect()->route('home');
    }

    /**
     * Recuerda la página desde la que se llegó al login o al registro
     * para volver a ella después de entrar.
     */
    public static function rememberIntendedUrl(Request $request): void
    {
        $previous = url()->previous();
        $authPaths = ['login', 'register', 'forgot-password', 'reset-password'];

        $isInternal = str_starts_with($previous, url('/'));
        $isAuthPage = collect($authPaths)->contains(fn ($path) => str_starts_with($previous, url($path)));

        if ($isInternal && ! $isAuthPage && $previous !== $request->fullUrl()) {
            $request->session()->put('url.intended', $previous);
        }
    }
}
