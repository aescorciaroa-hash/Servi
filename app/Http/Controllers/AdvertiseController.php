<?php

namespace App\Http\Controllers;

use App\Models\ContactEvent;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Anúnciate": lo que Comercity ofrece a negocios, independientes, empresas e instituciones.
 * Sin mensualidades: el negocio paga solo la visibilidad que quiere, cuando la quiere.
 */
class AdvertiseController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('advertise.index', [
            'prices' => Setting::prices(),
            'contactsLastMonth' => ContactEvent::contacts()->where('created_at', '>=', now()->subDays(30))->count(),
            'providerBusiness' => $user?->hasRole('provider') ? $user->businesses()->orderBy('id')->first() : null,
            'whatsapp' => fn (string $text) => Setting::servigoWhatsappUrl($text),
        ]);
    }
}
