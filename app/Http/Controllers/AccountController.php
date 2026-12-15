<?php

namespace App\Http\Controllers;

use App\Http\Resources\BusinessResource;
use App\Models\Business;
use App\Models\Message;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * "Mi cuenta" del cliente: favoritos, mensajes, reseñas, clasificados y sus datos.
 */
class AccountController extends Controller
{
    public const TABS = ['favoritos', 'mensajes', 'resenas', 'clasificados', 'datos'];

    public function index(Request $request): View
    {
        $user = $request->user();

        $favorites = $user->favorites()->approved()->with('category')->latest('favorites.created_at')->get();

        // Una conversación por negocio con el último mensaje
        $conversations = Message::with('business')
            ->where(fn ($q) => $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id))
            ->whereHas('business', fn ($q) => $q->where('user_id', '!=', $user->id))
            ->latest()
            ->get()
            ->unique('business_id')
            ->values();

        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'favoritos';

        return view('account.index', [
            'user' => $user,
            'tab' => $tab,
            'favorites' => BusinessResource::collection($favorites)->resolve($request),
            'conversations' => $conversations,
            'reviews' => $user->reviews()->with('business')->latest()->get(),
            'classifieds' => $user->classifieds()->latest()->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [], ['name' => 'nombre', 'phone' => 'celular', 'address' => 'dirección']);

        $request->user()->update($validated);

        return redirect()->route('account', ['tab' => 'datos'])->with('success', 'Tus datos quedaron guardados.');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'La contraseña actual no es correcta.',
        ], ['current_password' => 'contraseña actual', 'password' => 'nueva contraseña']);

        $request->user()->update(['password' => Hash::make($request->input('password'))]);

        return redirect()->route('account', ['tab' => 'datos'])->with('success', 'Tu contraseña se cambió.');
    }
}
