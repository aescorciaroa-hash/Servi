<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Usuarios registrados con su rol, negocios y saldo.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $users = User::with('role')
            ->withCount('businesses')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.usuarios', [
            'users' => $users,
            'search' => $search,
            'totalBalance' => User::sum('balance'),
        ]);
    }
}
