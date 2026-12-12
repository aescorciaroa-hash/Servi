<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Página de registro de clientes.
     */
    public function create(Request $request): View
    {
        AuthenticatedSessionController::rememberIntendedUrl($request);

        return view('auth.register');
    }

    /**
     * Registra un cliente nuevo y le inicia sesión.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'role_id' => Role::where('nombre', $validated['role'] ?? 'client')->value('id') ?? Role::CLIENT,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'vehicle' => $validated['vehicle'] ?? null,
            'plate' => $validated['plate'] ?? null,
            'estado' => 'activo',
        ]);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
