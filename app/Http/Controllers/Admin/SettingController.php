<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Ajustes: precios de lo que vende Comercity y datos de contacto y de pago.
     */
    public function edit(): View
    {
        return view('admin.ajustes', [
            'prices' => Setting::prices(),
            'labels' => collect(Setting::PRICES)->map(fn ($price) => $price['label']),
            'whatsapp' => Setting::servigoWhatsapp(),
            'account' => Setting::transferAccount(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = collect(Setting::PRICES)->mapWithKeys(fn ($price, $key) => ["prices.{$key}" => ['required', 'integer', 'min:0', 'max:10000000']])->all();

        $validated = $request->validate($rules + [
            'whatsapp' => ['nullable', 'string', 'regex:/^[0-9 +()-]{7,20}$/'],
            'account_number' => ['required', 'string', 'max:40'],
            'account_holder' => ['required', 'string', 'max:80'],
        ], [
            'whatsapp.regex' => 'Escribe un número de WhatsApp válido.',
        ]);

        foreach (array_keys(Setting::PRICES) as $key) {
            Setting::put($key, (int) $validated['prices'][$key]);
        }
        Setting::put('servigo_whatsapp', $validated['whatsapp'] ?? '');
        Setting::put('transfer_account_number', $validated['account_number']);
        Setting::put('transfer_account_holder', $validated['account_holder']);

        return back()->with('success', 'Ajustes guardados correctamente.');
    }
}
