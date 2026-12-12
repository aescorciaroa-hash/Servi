<?php

namespace App\Http\Controllers;

use App\Http\Resources\BusinessResource;
use App\Models\Business;
use App\Models\Category;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Página principal: hero, vitrina comercial, promociones y directorio.
     */
    public function index(Request $request): View
    {
        $businesses = Business::approved()
            ->with(['category', 'products'])
            ->orderBy('id')
            ->get();

        $categories = Category::orderBy('position')->get(['id', 'label', 'icon']);

        $promotions = Promotion::active()->with('business')->latest('starts_at')->get();

        return view('home', [
            'businesses' => BusinessResource::collection($businesses)->resolve($request),
            'categories' => $categories,
            'promotions' => $promotions->map->toCard()->values(),
            'bannerAds' => $this->bannerAds($promotions, $businesses),
            'location' => session('location', 'Yaguará'),
        ]);
    }

    /**
     * Vitrina comercial: primero las pautas pagadas y luego los negocios verificados.
     */
    private function bannerAds($promotions, $businesses): array
    {
        $categoryByIcon = ['Hotel' => 'Alojamiento', 'PenTool' => 'Tatuajes & Arte'];

        $sponsored = $promotions->map(fn (Promotion $promo) => [
            'id' => 'promo-'.$promo->id,
            'link' => route('provider.show', $promo->business_id).'#promo-'.$promo->id,
            'businessName' => $promo->display_name,
            'category' => $categoryByIcon[$promo->category_icon] ?? 'Gastronomía',
            'phrase' => $promo->description,
            'image' => $promo->image ?: '/uploads/food_factory_cover.jpg',
            'isSponsored' => true,
            'rating' => '5.0',
            'badgeText' => '⭐ PATROCINADO',
            'cardBorder' => 'border-[#ff6b00]/40 hover:border-[#ff6b00]',
            'glowShadow' => 'shadow-[0_0_20px_rgba(255,107,0,0.18)]',
        ]);

        $verified = $businesses->where('verified', true)->take(8)->map(fn (Business $business) => [
            'id' => (string) $business->id,
            'link' => route('provider.show', $business),
            'businessName' => $business->name,
            'category' => $business->category_label ?? $business->category?->label,
            'phrase' => $business->description ?: 'Calidad garantizada y atención personalizada en Yaguará.',
            'image' => $business->avatar ?: ($business->cover_image ?: '/uploads/food_factory_cover.jpg'),
            'isSponsored' => false,
            'rating' => number_format((float) $business->rating, 1),
            'badgeText' => '✓ VERIFICADO',
            'cardBorder' => 'border-white/10 hover:border-[#ff6b00]/50',
            'glowShadow' => 'shadow-lg hover:shadow-[0_4px_20px_rgba(255,107,0,0.15)]',
        ]);

        $ads = $sponsored->concat($verified)->values()->all();

        // Con pocos anuncios se duplica la lista para que el carrusel no quede vacío
        return count($ads) < 5 ? array_merge($ads, $ads) : $ads;
    }
}
