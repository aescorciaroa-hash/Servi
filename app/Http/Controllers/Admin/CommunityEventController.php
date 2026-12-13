<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommunityEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Eventos del municipio (fiestas, ferias, torneos) para la guía turística y la portada.
 */
class CommunityEventController extends Controller
{
    public function index(): View
    {
        return view('admin.eventos', [
            'events' => CommunityEvent::orderByDesc('starts_at')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'starts_at' => ['required', 'date'],
            'place' => ['nullable', 'string', 'max:120'],
            'sponsor_name' => ['nullable', 'string', 'max:120'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            $fileName = 'evento_'.time().'_'.Str::random(6).'.'.$request->file('image')->getClientOriginalExtension();
            $request->file('image')->storeAs('', $fileName, 'uploads');
            $validated['image'] = '/uploads/'.$fileName;
        }

        CommunityEvent::create($validated + ['is_active' => true]);

        return back()->with('success', 'Evento publicado.');
    }

    public function destroy(CommunityEvent $event): RedirectResponse
    {
        $event->delete();

        return back()->with('success', 'Evento eliminado.');
    }
}
