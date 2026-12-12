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
     * Ajustes del sistema: comisión base y alertas de moderación.
     */
    public function edit(): View
    {
        return view('admin.ajustes', [
            'commission' => (float) Setting::get('commission_percentage', 5),
            'notifications' => (bool) Setting::get('moderation_notifications', 1),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'commission' => ['required', 'numeric', 'min:0', 'max:50'],
            'notifications' => ['nullable', 'boolean'],
        ]);

        Setting::put('commission_percentage', $validated['commission']);
        Setting::put('moderation_notifications', $request->boolean('notifications') ? 1 : 0);

        return back()->with('success', 'Ajustes guardados correctamente.');
    }
}
