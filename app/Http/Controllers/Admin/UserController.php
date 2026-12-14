<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Usuarios registrados con su rol, negocios y saldo.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $roles = ['negocios' => Role::PROVIDER, 'clientes' => Role::CLIENT, 'admins' => Role::ADMIN];
        $role = array_key_exists($request->query('rol'), $roles) ? $request->query('rol') : null;

        $users = User::with('role')
            ->withCount('businesses')
            ->when($role, fn ($q) => $q->where('role_id', $roles[$role]))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.usuarios', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'roleCounts' => User::selectRaw('role_id, count(*) as total')->groupBy('role_id')->pluck('total', 'role_id'),
            'newThisWeek' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'totalBalance' => User::sum('balance'),
            'owners' => User::where('role_id', Role::ADMIN)->orderBy('created_at')->get(),
        ]);
    }

    /**
     * Agrega otro super admin (dueño del sistema).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ], [], [
            'name' => 'nombre', 'email' => 'correo', 'phone' => 'celular', 'password' => 'contraseña',
        ]);

        $owner = new User;
        $owner->forceFill([
            'role_id' => Role::ADMIN,
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'email_verified_at' => now(),
        ])->save();

        return back()->with('success', "Super admin agregado: {$owner->email}.");
    }
}
