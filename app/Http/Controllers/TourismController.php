<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Category;
use App\Models\CommunityEvent;
use App\Models\Sponsor;
use Illuminate\View\View;

/**
 * Guía turística de Yaguará: hoteles, comida típica y eventos. Las reservas se hacen por
 * WhatsApp con un código de referido (el negocio paga una comisión por reserva referida).
 */
class TourismController extends Controller
{
    public function index(): View
    {
        $categories = Category::tourism()->orderBy('position')->get();

        $businesses = Business::approved()
            ->whereIn('category_id', $categories->pluck('id'))
            ->with('category')
            ->orderByRaw('CASE WHEN featured_until > ? THEN 0 ELSE 1 END', [now()])
            ->orderByDesc('rating')
            ->get()
            ->groupBy('category_id');

        return view('tourism.index', [
            'categories' => $categories,
            'businesses' => $businesses,
            'events' => CommunityEvent::upcoming()->get(),
            'sponsors' => Sponsor::current()->where('placement', 'ally')->get(),
        ]);
    }
}
