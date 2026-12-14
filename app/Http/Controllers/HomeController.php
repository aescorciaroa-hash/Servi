<?php

namespace App\Http\Controllers;

use App\Http\Resources\BusinessResource;
use App\Models\Business;
use App\Models\Category;
use App\Models\CommunityEvent;
use App\Models\Promotion;
use App\Models\Sponsor;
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
            // Los destacados (pagados con saldo) salen primero
            ->orderByRaw('CASE WHEN featured_until > ? THEN 0 ELSE 1 END', [now()])
            ->orderBy('id')
            ->get();

        $sponsors = Sponsor::current()->with('category')->get();

        $categories = Category::orderBy('position')->get(['id', 'label', 'icon']);

        $promotions = Promotion::active()->with('business')->latest('starts_at')->get();

        return view('home', [
            'businesses' => BusinessResource::collection($businesses)->resolve($request),
            'categories' => $categories,
            'promotions' => $promotions->map->toCard()->values(),
            'bannerAds' => $this->bannerAds($promotions, $businesses),
            'location' => session('location', 'Yaguará'),
            'homeSponsors' => $sponsors->where('placement', 'home')->values(),
            'allies' => $sponsors->where('placement', 'ally')->values(),
            // Patrocinador de cada categoría: "Categoría patrocinada por…"
            'categorySponsors' => $sponsors->where('placement', 'category')->whereNotNull('category_id')
                ->mapWithKeys(fn (Sponsor $sponsor) => [$sponsor->category_id => $sponsor->name]),
            'nextEvents' => CommunityEvent::upcoming()->limit(3)->get(),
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
            'image' => \App\Support\Thumb::url($promo->image ?: '/images/hero_mirador_loma_panorama.webp', 160),
            'isSponsored' => true,
            'rating' => $promo->business?->ratingLabel() ?? 'Nuevo',
            'badgeText' => '⭐ PATROCINADO',
            'cardBorder' => 'border-primary/40 hover:border-primary',
            'glowShadow' => 'shadow-[0_0_20px_rgba(0,82,204,0.18)]',
        ]);

        $featured = $businesses->filter->isFeatured()->map(fn (Business $business) => [
            'id' => 'featured-'.$business->id,
            'link' => route('provider.show', $business),
            'businessName' => $business->name,
            'category' => $business->category_label ?? $business->category?->label,
            'phrase' => $business->description ?: 'Calidad garantizada y atención personalizada en Yaguará.',
            'image' => \App\Support\Thumb::url($business->avatar ?: ($business->cover_image ?: '/images/hero_mirador_loma_panorama.webp'), 160),
            'isSponsored' => true,
            'rating' => $business->ratingLabel(),
            'badgeText' => '⭐ DESTACADO',
            'cardBorder' => 'border-primary/40 hover:border-primary',
            'glowShadow' => 'shadow-[0_0_20px_rgba(0,82,204,0.18)]',
        ]);

        $verified = $businesses->where('verified', true)->reject->isFeatured()->take(8)->map(fn (Business $business) => [
            'id' => (string) $business->id,
            'link' => route('provider.show', $business),
            'businessName' => $business->name,
            'category' => $business->category_label ?? $business->category?->label,
            'phrase' => $business->description ?: 'Calidad garantizada y atención personalizada en Yaguará.',
            'image' => \App\Support\Thumb::url($business->avatar ?: ($business->cover_image ?: '/images/hero_mirador_loma_panorama.webp'), 160),
            'isSponsored' => false,
            'rating' => $business->ratingLabel(),
            'badgeText' => '✓ VERIFICADO',
            'cardBorder' => 'border-white/10 hover:border-primary/50',
            'glowShadow' => 'shadow-lg hover:shadow-[0_4px_20px_rgba(0,82,204,0.15)]',
        ]);

        $ads = $sponsored->concat($featured)->concat($verified)->values()->all();

        // Con pocos anuncios se duplica la lista para que el carrusel no quede vacío
        return count($ads) < 5 ? array_merge($ads, $ads) : $ads;
    }
}
