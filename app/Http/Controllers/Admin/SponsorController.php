<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Sponsor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Patrocinadores por contrato: banner de la portada, patrocinio de categoría y aliados
 * institucionales (convenios con Alcaldía, Gobernación, Cámara de Comercio...).
 */
class SponsorController extends Controller
{
    public function index(): View
    {
        return view('admin.patrocinios', [
            'sponsors' => Sponsor::with('category')->orderByDesc('is_active')->orderByDesc('ends_on')->get(),
            'categories' => Category::orderBy('position')->get(['id', 'label']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Sponsor::create($this->validated($request));

        return back()->with('success', 'Patrocinio creado.');
    }

    public function update(Request $request, Sponsor $sponsor): RedirectResponse
    {
        // Desde la lista solo se activa o pausa
        $sponsor->update(['is_active' => $request->boolean('is_active')]);

        return back()->with('success', $sponsor->is_active ? 'Patrocinio activado.' : 'Patrocinio pausado.');
    }

    public function destroy(Sponsor $sponsor): RedirectResponse
    {
        $sponsor->delete();

        return back()->with('success', 'Patrocinio eliminado.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'url' => ['nullable', 'url', 'max:255'],
            'placement' => ['required', Rule::in(array_keys(Sponsor::PLACEMENTS))],
            'category_id' => ['nullable', 'required_if:placement,category', 'exists:categories,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'monthly_amount' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ], [
            'category_id.required_if' => 'Elige la categoría patrocinada.',
        ]);

        if ($request->hasFile('image')) {
            $fileName = 'sponsor_'.time().'_'.Str::random(6).'.'.$request->file('image')->getClientOriginalExtension();
            $request->file('image')->storeAs('', $fileName, 'uploads');
            $validated['image'] = '/uploads/'.$fileName;
        }

        if ($validated['placement'] !== 'category') {
            $validated['category_id'] = null;
        }

        return $validated + ['is_active' => true];
    }
}
