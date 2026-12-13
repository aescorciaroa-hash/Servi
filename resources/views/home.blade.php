@extends('layouts.app')

@php
    // Ícono de la etiqueta de cada promoción (igual que en el Home original)
    $promoIcon = fn ($icon) => match ($icon) {
        'PenTool' => 'lucide-pen-tool',
        'Utensils' => 'lucide-utensils',
        'Hotel' => 'lucide-hotel',
        default => 'lucide-wrench',
    };

    // Carrusel del hero: lugares emblemáticos de Yaguará
    $heroSlides = [
        ['image' => 'images/hero_mirador_loma_panorama.webp', 'alt' => 'Panorámica del Mirador Loma de San Pedro'],
        ['image' => 'images/hero_cueva_rica.webp', 'alt' => 'Pictografías prehistóricas de Cueva Rica'],
        ['image' => 'images/hero_mural_yaguarasaurus.webp', 'alt' => 'Mural fósil de Yaguarasaurus en Yaguará'],
        ['image' => 'images/hero_muelle_puerto_yaguara.webp', 'alt' => 'Muelle de Puerto Yaguará al atardecer'],
        ['image' => 'images/hero_mural_tropical.webp', 'alt' => 'Mural tropical de Yaguará con aves'],
        ['image' => 'images/hero_mural_arte_local.webp', 'alt' => 'Mural de arte local en una fachada de Yaguará'],
        ['image' => 'images/hero_charco_el_polvo.webp', 'alt' => 'Aguas turquesas y naturaleza en El Charco el Polvo'],
        ['image' => 'images/hero_parque_angel_maria_paredes.webp', 'alt' => 'Parque Ángel María Paredes al anochecer en Yaguará'],
        ['image' => 'images/hero_pozas_turquesas.webp', 'alt' => 'Pozas turquesas en la selva'],
    ];
    $heroOverlay = 'linear-gradient(90deg, rgb(var(--hero-fade)) 0%, rgb(var(--hero-fade)) 28%, rgb(var(--hero-fade) / 0.96) 36%, rgb(var(--hero-fade) / 0.78) 44%, rgb(var(--hero-fade) / 0.5) 52%, rgb(var(--hero-fade) / 0.22) 62%, rgb(var(--hero-fade) / 0) 74%), linear-gradient(0deg, rgb(var(--hero-fade) / 0.88) 0%, rgb(var(--hero-fade) / 0) 23%)';
    $heroSideMask = 'linear-gradient(90deg, transparent 0%, rgba(0, 0, 0, 0.22) 10%, rgba(0, 0, 0, 0.68) 24%, #000 42%)';

    // Accesos rápidos del hero: filtran el directorio de abajo
    $heroShortcuts = [
        ['label' => 'Comercios<br>locales', 'aria' => 'Comercios locales', 'icon' => 'lucide-store', 'tone' => 'tone-amber', 'type' => 'commerce', 'category' => null],
        ['label' => 'Servicios prof.', 'aria' => 'Servicios profesionales', 'icon' => 'lucide-wrench', 'tone' => 'tone-teal', 'type' => 'services', 'category' => null],
        ['label' => 'Restaurantes', 'aria' => 'Restaurantes', 'icon' => 'lucide-utensils', 'tone' => 'tone-coral', 'type' => 'all', 'category' => 'comidas_rapidas'],
        ['label' => 'Y mucho<br>más...', 'aria' => 'Ver todos los rubros', 'icon' => 'lucide-package', 'tone' => 'tone-violet', 'type' => 'all', 'category' => null],
    ];
@endphp

@section('glow-background', true)

@section('content')
<div class="space-y-8" x-data="directory({ businesses: @js($businesses), categories: @js($categories) })">

    {{-- Hero banner: el contenido permanece fijo y solo cambia la fotografía (lugares emblemáticos de Yaguará) --}}
    <div
        x-data="heroCarousel({{ count($heroSlides) }})"
        class="group relative isolate flex min-h-[500px] w-full items-center overflow-hidden rounded-[2rem] border border-white/10 bg-canvas shadow-2xl sm:min-h-[430px] xl:aspect-[2025/547] xl:min-h-0"
    >
        @foreach ($heroSlides as $index => $slide)
            <div
                x-bind:class="{ 'opacity-100 z-10': current === {{ $index }}, 'opacity-0 z-0 pointer-events-none': current !== {{ $index }} }"
                @class(['absolute inset-0 h-full w-full transition-opacity duration-1000 ease-in-out', 'opacity-100 z-10' => $index === 0, 'opacity-0 z-0 pointer-events-none' => $index !== 0])
            >
                <div class="absolute inset-0 h-full w-full overflow-hidden">
                    <img
                        src="{{ asset($slide['image']) }}"
                        alt="{{ $slide['alt'] }}"
                        @if ($index > 0) loading="lazy" @endif
                        decoding="async"
                        class="absolute right-0 top-0 h-full w-auto max-w-none"
                        style="mask-image: {{ $heroSideMask }}; -webkit-mask-image: {{ $heroSideMask }}; transform: scaleX(1.4); transform-origin: right center;"
                    >
                </div>
            </div>
        @endforeach

        <div class="pointer-events-none absolute inset-0 z-[15]" style="background-image: {{ $heroOverlay }}" aria-hidden="true"></div>

        <div class="absolute right-0 top-0 z-20 flex h-16 w-16 items-start justify-end rounded-bl-[2rem] bg-brand p-3 sm:h-20 sm:w-20">
            <x-lucide-map-pin class="h-6 w-6 fill-gold text-gold sm:h-8 sm:w-8" aria-hidden="true" />
        </div>

        <div class="relative z-20 w-full px-4 py-10 sm:px-8 lg:px-10">
            <div class="max-w-[700px]">
                <div class="tone-green mb-4 flex items-center gap-2 text-xs font-black uppercase tracking-[0.2em] text-primary sm:text-sm">
                    <x-lucide-map-pin class="h-4 w-4 fill-primary" aria-hidden="true" />
                    <span>Descubre, apoya y conecta</span>
                </div>

                <h1 class="max-w-[680px] text-3xl font-black leading-tight text-white sm:text-4xl lg:text-[2.65rem]">
                    Servicios y comercios locales en <span class="text-primary" x-text="$store.directory.location === 'Todo Huila' ? 'el Huila' : $store.directory.location">{{ $location }}</span>
                </h1>

                <p class="mt-3 max-w-md text-sm leading-relaxed text-white/85 sm:text-[15px]">
                    Encuentra lo que necesitas, apoya el talento local y disfruta de las mejores ofertas en un solo lugar.
                </p>

                <div class="mt-5 flex flex-wrap items-center gap-x-2 gap-y-4 sm:gap-x-3">
                    @foreach ($heroShortcuts as $shortcut)
                        <button
                            type="button"
                            @click="$store.directory.businessType = @js($shortcut['type']); $store.directory.selectedCategory = @js($shortcut['category']); document.getElementById('directorio')?.scrollIntoView({ behavior: 'smooth' })"
                            class="flex w-[68px] flex-col items-center gap-1.5 text-center text-[10px] font-semibold leading-tight text-white transition-transform hover:-translate-y-1 sm:w-[82px] sm:text-xs"
                            aria-label="{{ $shortcut['aria'] }}"
                        >
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl {{ $shortcut['tone'] }} bg-brand/10 text-primary sm:h-14 sm:w-14">
                                <x-dynamic-component :component="$shortcut['icon']" class="h-6 w-6 sm:h-7 sm:w-7" aria-hidden="true" />
                            </span>
                            <span>{!! $shortcut['label'] !!}</span>
                        </button>
                    @endforeach

                    <span class="hidden h-14 w-px bg-white/20 sm:block" aria-hidden="true"></span>

                    <a
                        href="{{ route('business.register') }}"
                        class="inline-flex min-h-12 flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-full bg-gradient-to-r from-brand-deep to-brand px-5 py-3 text-sm font-black text-white shadow-[0_0_24px_rgba(0,82,204,0.35)] transition hover:scale-[1.03] hover:shadow-[0_0_30px_rgba(0,82,204,0.5)] active:scale-95 sm:flex-none sm:px-7 sm:text-base"
                    >
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white keep-colors text-brand">
                            <x-lucide-plus class="h-4 w-4" aria-hidden="true" />
                        </span>
                        Registrar mi negocio
                        <x-lucide-chevron-right class="h-4 w-4" aria-hidden="true" />
                    </a>
                </div>
            </div>
        </div>

        <div class="absolute bottom-4 right-5 z-20 flex items-center gap-1.5 sm:bottom-5 sm:right-8">
            @foreach ($heroSlides as $index => $slide)
                <button
                    type="button"
                    @click="go({{ $index }})"
                    title="Ver diapositiva {{ $index + 1 }}"
                    aria-label="Ver diapositiva {{ $index + 1 }}"
                    x-bind:aria-current="current === {{ $index }} ? 'true' : null"
                    @class(['h-2.5 rounded-full transition-all', 'w-6 bg-brand' => $index === 0, 'w-2.5 bg-white/60 hover:bg-white' => $index !== 0])
                    x-bind:class="{ 'w-6 bg-brand': current === {{ $index }}, 'w-2.5 bg-white/60 hover:bg-white': current !== {{ $index }} }"
                ></button>
            @endforeach
        </div>
    </div>

    {{-- Animated Business Ad Banner (Vitrina Comercial Servi-Go) --}}
    <x-business-ad-banner :ads="$bannerAds" />

    {{-- Patrocinadores de la portada (contratos con empresas de la región) --}}
    @if ($homeSponsors->isNotEmpty())
        <div class="grid gap-4 {{ $homeSponsors->count() > 1 ? 'md:grid-cols-2' : '' }}">
            @foreach ($homeSponsors as $sponsor)
                <a href="{{ $sponsor->url ?: '#' }}" @if ($sponsor->url) target="_blank" rel="noopener sponsored" @endif
                    class="dark group relative flex min-h-[140px] items-center overflow-hidden rounded-[1.75rem] border border-white/10 bg-zinc-950 p-6 shadow-xl">
                    @if ($sponsor->image)
                        <img src="{{ $sponsor->image }}" alt="{{ $sponsor->name }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-60 transition-transform duration-700 group-hover:scale-105" />
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-r from-black/90 via-black/60 to-transparent"></div>
                    <div class="relative">
                        <span class="text-[10px] font-black uppercase tracking-[0.2em] text-gold-ink">Patrocinador oficial</span>
                        <h3 class="mt-1 text-2xl font-black text-white">{{ $sponsor->name }}</h3>
                        @if ($sponsor->tagline)
                            <p class="mt-1 max-w-md text-sm text-white/80">{{ $sponsor->tagline }}</p>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    {{-- Promociones destacadas Section --}}
    @if ($promotions->isNotEmpty())
        <div class="tone-coral animate-in fade-in slide-in-from-top-4 duration-500">

            {{-- Header --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 px-1">
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                    <x-lucide-megaphone class="w-6 h-6 text-primary" stroke-width="2.5" />
                    <h3 class="text-2xl font-black text-white tracking-tight">
                        Promociones destacadas
                    </h3>
                    <span class="inline-flex items-center gap-1.5 bg-brand/10 text-primary text-xs font-bold px-3 py-1 rounded-full border border-primary/30">
                        <x-lucide-clock class="w-3.5 h-3.5" /> Por tiempo limitado
                    </span>
                </div>

                {{-- Action Buttons & Navigation --}}
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="$store.auth.role === 'provider' ? $store.promo.open() : (window.location.href = @js(route('advertise')))"
                        class="flex items-center gap-1.5 text-xs font-extrabold text-white bg-gradient-to-r from-brand to-brand-deep hover:from-brand-hover hover:to-brand px-4 py-2 rounded-full shadow-md shadow-brand/25 transition-all hover:scale-105"
                    >
                        <x-lucide-sparkles class="w-3.5 h-3.5" />
                        <span>Pautar mi negocio (${{ number_format(\App\Models\Setting::price('price_promotion'), 0, ',', '.') }} / 24h)</span>
                    </button>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="w-8 h-8 rounded-full bg-raised hover:bg-field border border-white/10 flex items-center justify-center text-zinc-400 hover:text-white transition-colors"
                            title="Anterior"
                        >
                            <x-lucide-chevron-left class="w-4 h-4" />
                        </button>
                        <button
                            type="button"
                            class="w-8 h-8 rounded-full bg-raised hover:bg-field border border-white/10 flex items-center justify-center text-zinc-400 hover:text-white transition-colors"
                            title="Siguiente"
                        >
                            <x-lucide-chevron-right class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </div>

            {{-- Cards Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach ($promotions as $promo)
                    <a
                        href="{{ route('provider.show', $promo['providerId']) }}#{{ $promo['id'] }}"
                        class="dark relative rounded-[1.75rem] overflow-hidden p-6 bg-gradient-to-br {{ $promo['color'] }} border {{ $promo['border'] ?: 'border-white/10' }} shadow-xl flex items-center justify-between group hover:scale-[1.02] transition-transform duration-200 min-h-[235px]"
                    >
                        {{-- Left Content --}}
                        <div class="relative z-10 w-[58%] pr-2 flex flex-col justify-between h-full">
                            <div>
                                {{-- Tag badge --}}
                                <div class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider mb-2.5 bg-black/35 backdrop-blur-sm px-3 py-1 rounded-full border border-white/15 text-white">
                                    <x-dynamic-component :component="$promoIcon($promo['categoryIcon'])" class="w-3.5 h-3.5 text-white" stroke-width="2.2" />
                                    <span>{{ $promo['providerName'] }}</span>
                                </div>

                                {{-- Title --}}
                                <h4 class="font-black text-xl leading-tight mb-2 text-white drop-shadow-md">
                                    {{ $promo['title'] }}
                                </h4>

                                {{-- Description --}}
                                <p class="text-xs text-white/90 leading-relaxed font-normal mb-4">
                                    {{ $promo['description'] }}
                                </p>
                            </div>

                            {{-- Time Badge --}}
                            <div>
                                <div class="text-xs font-bold bg-white keep-colors text-zinc-950 px-3.5 py-1.5 rounded-full inline-flex items-center gap-1.5 shadow-md">
                                    <x-lucide-clock class="w-3.5 h-3.5 text-zinc-950" />
                                    <span>Quedan {{ $promo['daysLeft'] ?: 2 }} {{ $promo['daysLeft'] === 1 ? 'día' : 'días' }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Right Image with Smooth Gradient Mask --}}
                        <div class="absolute right-0 top-0 bottom-0 w-[48%] pointer-events-none overflow-hidden">
                            <img
                                src="{{ $promo['image'] }}"
                                alt="{{ $promo['title'] }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                style="mask-image: linear-gradient(to right, transparent 0%, black 35%); -webkit-mask-image: linear-gradient(to right, transparent 0%, black 35%)"
                            />
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Directorio en mapa Section --}}
    <div class="w-full">
        <div class="tone-green relative w-full rounded-[1.75rem] border border-white/[0.08] overflow-hidden bg-surface min-h-[170px] flex items-stretch shadow-2xl">

            {{-- Detailed Realistic Blueprint / Night Map Vector Background --}}
            <div class="absolute inset-0 z-0 pointer-events-none">
                <svg class="w-full h-full opacity-70" viewBox="0 0 1200 320" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg">
                    {{-- Map Grid Roads (Thin Slate) --}}
                    <g stroke="#131e2d" stroke-width="1.5" opacity="0.6">
                        <line x1="0" y1="40" x2="1200" y2="40" />
                        <line x1="0" y1="90" x2="1200" y2="90" />
                        <line x1="0" y1="140" x2="1200" y2="140" />
                        <line x1="0" y1="190" x2="1200" y2="190" />
                        <line x1="0" y1="240" x2="1200" y2="240" />
                        <line x1="0" y1="290" x2="1200" y2="290" />
                        <line x1="100" y1="0" x2="100" y2="320" />
                        <line x1="220" y1="0" x2="220" y2="320" />
                        <line x1="340" y1="0" x2="340" y2="320" />
                        <line x1="460" y1="0" x2="460" y2="320" />
                        <line x1="580" y1="0" x2="580" y2="320" />
                        <line x1="700" y1="0" x2="700" y2="320" />
                        <line x1="820" y1="0" x2="820" y2="320" />
                        <line x1="940" y1="0" x2="940" y2="320" />
                        <line x1="1060" y1="0" x2="1060" y2="320" />
                    </g>

                    {{-- Major Arterial Roads (Angled & Curved) --}}
                    <g stroke="#1d2c40" stroke-width="2.5" opacity="0.8">
                        <path d="M0,80 Q250,120 500,70 T1000,110 T1200,90" fill="none" />
                        <path d="M0,230 Q300,180 600,220 T1100,190 T1200,200" fill="none" />
                        <path d="M200,0 L420,180 L520,320" fill="none" />
                        <path d="M780,0 L660,160 L800,320" fill="none" />
                        <path d="M920,0 L880,180 L1020,320" fill="none" />
                    </g>

                    {{-- Winding Blue River --}}
                    <path d="M620,-20 C640,60 580,120 570,180 C560,240 600,280 640,340" stroke="#023b6b" stroke-width="26" stroke-linecap="round" fill="none" />
                    <path d="M620,-20 C640,60 580,120 570,180 C560,240 600,280 640,340" stroke="#0284c7" stroke-width="14" stroke-linecap="round" fill="none" />
                    <path d="M620,-20 C640,60 580,120 570,180 C560,240 600,280 640,340" stroke="#38bdf8" stroke-width="4" stroke-linecap="round" opacity="0.7" fill="none" />
                </svg>

                {{-- Radial gradient vignette to keep text readable --}}
                <div class="absolute inset-0 bg-gradient-to-r from-surface via-surface/80 to-transparent w-[45%]"></div>
                <div class="absolute inset-0 bg-gradient-to-l from-surface via-transparent to-transparent w-[30%]"></div>

                {{-- Glowing Pins --}}
                @foreach ([['32%', '48%'], ['86%', '38%'], ['88%', '50%'], ['34%', '79%'], ['88%', '74%']] as [$top, $left])
                    <div class="absolute -translate-x-1/2 -translate-y-1/2" style="top: {{ $top }}; left: {{ $left }}">
                        <div class="relative w-6 h-6 text-primary drop-shadow-[0_0_8px_rgba(25,115,66,0.85)]">
                            <x-lucide-map-pin class="w-full h-full fill-primary" stroke="none" />
                            <div class="absolute top-[41%] left-1/2 -translate-x-1/2 -translate-y-1/2 w-[8px] h-[8px] bg-white keep-colors rounded-full flex items-center justify-center">
                                <div class="w-1 h-1 bg-brand rounded-full"></div>
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- Main Glowing Pin with Yaguará Pill (Center Right) --}}
                <div class="absolute top-[48%] left-[63%] -translate-x-1/2 -translate-y-1/2 flex items-center">
                    <div class="relative flex items-center justify-center">
                        {{-- Large outer glow rings --}}
                        <div class="absolute w-28 h-28 bg-brand/25 rounded-full blur-xl animate-pulse"></div>
                        <div class="absolute w-16 h-16 bg-brand/30 rounded-full blur-md"></div>
                        <div class="absolute w-12 h-12 border-2 border-primary/70 rounded-full animate-ping"></div>

                        {{-- Main Pin Icon --}}
                        <div class="relative w-9 h-9 text-primary drop-shadow-[0_0_16px_rgba(25,115,66,1)] z-10">
                            <x-lucide-map-pin class="w-full h-full fill-primary" stroke="none" />
                            <div class="absolute top-[41.5%] left-1/2 -translate-x-1/2 -translate-y-1/2 w-3.5 h-3.5 bg-white keep-colors rounded-full flex items-center justify-center shadow-inner">
                                <div class="w-1.5 h-1.5 bg-brand rounded-full"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Yaguará Tag --}}
                    <div class="ml-3 bg-surface/90 backdrop-blur-md px-3.5 py-1 rounded-full border border-white/15 text-white font-bold text-xs shadow-xl relative z-20 whitespace-nowrap">
                        Yaguará
                    </div>
                </div>
            </div>

            {{-- Section Content --}}
            <div class="relative z-10 w-full flex flex-col md:flex-row justify-between items-start md:items-center p-6 sm:p-8 gap-6">

                {{-- Left Column: Text + Button --}}
                <div class="flex flex-col items-start gap-4">
                    <div class="flex items-start gap-3.5 text-left">
                        <div class="p-1 rounded-lg">
                            <x-lucide-map class="w-8 h-8 text-primary" stroke-width="2.2" />
                        </div>
                        <div>
                            <h3 class="text-xl sm:text-2xl font-black text-white mb-1 tracking-tight leading-none">
                                Directorio en mapa
                            </h3>
                            <p class="text-xs sm:text-sm text-zinc-300 font-normal">
                                Explora los negocios más cercanos a tu ubicación.
                            </p>
                        </div>
                    </div>

                    <button
                        @click="showMap = !showMap"
                        class="flex items-center justify-center bg-brand hover:bg-brand-deep text-white font-bold py-3 px-6 rounded-full transition-all duration-200 shadow-[0_4px_20px_rgba(25,115,66,0.4)] text-sm group"
                    >
                        <x-lucide-navigation class="w-4 h-4 mr-2 fill-white text-white group-hover:translate-x-0.5 transition-transform" />
                        <span x-text="showMap ? 'Ocultar mapa' : 'Explorar mapa'"></span>
                        <x-lucide-chevron-right class="w-4 h-4 ml-1.5 group-hover:translate-x-0.5 transition-transform" />
                    </button>
                </div>

                {{-- Right Column: Stats Box --}}
                <div class="bg-surface/90 backdrop-blur-md border border-white/[0.08] rounded-2xl p-5 flex flex-col items-center justify-center min-w-[210px] shadow-2xl">
                    <div class="flex items-center gap-1.5 text-xs text-zinc-300 font-semibold mb-1">
                        <x-lucide-target class="w-4 h-4 text-primary" stroke-width="2.5" />
                        <span>Negocios cerca de ti</span>
                    </div>
                    <div class="text-[2.6rem] font-black text-primary leading-none tracking-tight my-1 drop-shadow-sm">
                        {{ count($businesses) }}
                    </div>
                    <div class="text-xs text-zinc-400 font-medium">
                        {{ count($businesses) === 1 ? 'establecimiento' : 'establecimientos' }}
                    </div>
                </div>

            </div>
        </div>

        {{-- Expanded Interactive Leaflet Map --}}
        <template x-if="showMap">
            <div class="mt-4 animate-in fade-in slide-in-from-top-2 duration-300">
                <div class="bg-surface p-2 rounded-[2rem] border border-white/5">
                    <x-interactive-map businesses="filteredBusinesses" closest="closestBusinessId" />
                </div>
            </div>
        </template>
    </div>

    {{-- Dedicated Directory Section & Filter Controls --}}
    <div id="directorio" class="space-y-4 pt-4 scroll-mt-28">

        {{-- Header & Main Info --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-2 border-b border-white/[0.08]">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-widest bg-brand/15 text-primary border border-primary/30 shadow-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-brand animate-pulse"></span>
                        Directorio Oficial
                    </span>
                    <span class="text-zinc-600 text-xs font-semibold">•</span>
                    <span class="text-zinc-400 text-xs font-semibold">Yaguará, Huila</span>
                </div>

                <h2 class="text-2xl sm:text-3xl font-black text-white tracking-tight flex flex-wrap items-center gap-3">
                    <span>Servicios y Comercios</span>
                    <span class="text-xs font-bold px-3 py-1 rounded-full bg-white/[0.06] border border-white/10 text-zinc-300" x-text="`${filteredBusinesses.length} ${filteredBusinesses.length === 1 ? 'establecimiento' : 'establecimientos'}`"></span>
                </h2>
                <p class="text-xs sm:text-sm text-zinc-400 mt-1 font-normal">
                    Filtra entre servicios especializados, oficios y comercios de la región.
                </p>
            </div>

            {{-- Quick Active Filters Reset --}}
            <div class="flex items-center gap-2 flex-wrap">
                <button
                    x-show="hasActiveFilters"
                    x-cloak
                    @click="resetFilters()"
                    class="flex items-center gap-1.5 text-xs font-bold text-zinc-300 hover:text-white bg-white/[0.06] hover:bg-white/[0.12] px-3.5 py-2 rounded-full border border-white/10 transition-all hover:border-primary/40 group"
                >
                    <x-lucide-rotate-ccw class="w-3.5 h-3.5 group-hover:-rotate-90 transition-transform" />
                    <span>Restablecer filtros</span>
                </button>
            </div>
        </div>

        {{-- Primary Filter Toolbar --}}
        <div class="bg-surface p-2.5 sm:p-3 rounded-2xl border border-white/[0.08] shadow-xl flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">

                {{-- 1. Botón de Filtros Desplegable en Lista (Tipo) --}}
                <div class="relative">
                    <button
                        type="button"
                        id="btn-filtro-tipo"
                        @click="isDirFilterOpen = !isDirFilterOpen"
                        :class="isServiceActive
                            ? 'bg-gradient-to-r from-ocean to-teal-700 text-white border-blue-400/40 shadow-blue-500/25 scale-[1.02]'
                            : isCommerceActive
                            ? 'bg-gradient-to-r from-amber-800 to-amber-700 text-white border-gold/60 shadow-gold/25 scale-[1.02]'
                            : 'bg-raised text-white border-white/10 hover:border-white/20'"
                        class="flex items-center gap-2.5 px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all duration-200 border shadow-lg"
                    >
                        <x-lucide-wrench class="w-4 h-4 text-blue-300" x-show="isServiceActive" />
                        <x-lucide-store class="w-4 h-4 text-amber-300" x-show="isCommerceActive" />
                        <x-lucide-filter class="w-4 h-4 text-primary" x-show="!isServiceActive && !isCommerceActive" />
                        <span x-text="isServiceActive ? 'Filtrar: Solo Servicios' : isCommerceActive ? 'Filtrar: Solo Comercio' : 'Filtrar: Todos'"></span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full bg-black/35 font-black" x-text="isServiceActive ? servicesCount : isCommerceActive ? commerceCount : totalCount"></span>
                        <x-lucide-chevron-down class="w-4 h-4 text-zinc-400 transition-transform duration-200" x-bind:class="isDirFilterOpen ? 'rotate-180 text-white' : ''" />
                    </button>

                    {{-- Lista Desplegable flotante --}}
                    <template x-if="isDirFilterOpen">
                        <div class="contents">
                            <div class="fixed inset-0 z-40" @click="isDirFilterOpen = false"></div>
                            <div class="absolute left-0 top-full mt-2 w-72 sm:w-80 bg-surface/98 backdrop-blur-xl border border-white/15 rounded-2xl shadow-2xl p-2 z-50 animate-in fade-in zoom-in-95 duration-150">
                                <div class="px-3 py-2 border-b border-white/10 flex items-center justify-between mb-1">
                                    <span class="text-[11px] font-black uppercase tracking-wider text-zinc-400">
                                        Seleccionar Filtro
                                    </span>
                                    <button
                                        x-show="$store.directory.businessType !== 'all'"
                                        @click="handleTypeChange('all')"
                                        class="text-[11px] font-bold text-primary hover:underline flex items-center gap-1"
                                    >
                                        <x-lucide-rotate-ccw class="w-3 h-3" /> Ver Todos
                                    </button>
                                </div>

                                <ul class="space-y-1">
                                    {{-- Opción 1: Todos --}}
                                    <li>
                                        <button
                                            type="button"
                                            @click="handleTypeChange('all')"
                                            :class="isAllActive
                                                ? 'bg-gradient-to-r from-brand/20 to-brand-deep/10 border border-primary/40 text-white'
                                                : 'hover:bg-white/5 text-zinc-300 hover:text-white'"
                                            class="w-full flex items-center justify-between px-3.5 py-3 rounded-xl transition-all text-left group"
                                        >
                                            <div class="flex items-center gap-3">
                                                <div :class="isAllActive ? 'bg-brand text-white shadow-md shadow-brand/30' : 'bg-white/5 text-zinc-400 group-hover:text-white'" class="w-9 h-9 rounded-xl flex items-center justify-center">
                                                    <x-lucide-layout-grid class="w-4 h-4" />
                                                </div>
                                                <div>
                                                    <div class="text-sm font-bold flex items-center gap-1.5">
                                                        <span>Todos los establecimientos</span>
                                                        <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-white/10 text-zinc-300" x-text="totalCount"></span>
                                                    </div>
                                                    <div class="text-xs text-zinc-400">Mostrar servicios y comercios</div>
                                                </div>
                                            </div>
                                            <x-lucide-check class="w-4 h-4 text-primary" x-show="isAllActive" />
                                        </button>
                                    </li>

                                    {{-- Opción 2: Solo Servicios --}}
                                    <li>
                                        <button
                                            type="button"
                                            @click="handleTypeChange('services')"
                                            :class="isServiceActive ? 'bg-blue-600/20 border border-blue-500/40 text-white' : 'hover:bg-white/5 text-zinc-300 hover:text-white'"
                                            class="w-full flex items-center justify-between px-3.5 py-3 rounded-xl transition-all text-left group"
                                        >
                                            <div class="flex items-center gap-3">
                                                <div :class="isServiceActive ? 'bg-blue-600 text-white shadow-md shadow-blue-500/30' : 'bg-white/5 text-blue-400'" class="w-9 h-9 rounded-xl flex items-center justify-center">
                                                    <x-lucide-wrench class="w-4 h-4" />
                                                </div>
                                                <div>
                                                    <div class="text-sm font-bold flex items-center gap-1.5 text-blue-300">
                                                        <span>Solo Servicios</span>
                                                        <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-blue-500/20 text-blue-200" x-text="servicesCount"></span>
                                                    </div>
                                                    <div class="text-xs text-zinc-400">Técnicos, oficios y profesionales</div>
                                                </div>
                                            </div>
                                            <x-lucide-check class="w-4 h-4 text-blue-400" x-show="isServiceActive" />
                                        </button>
                                    </li>

                                    {{-- Opción 3: Solo Comercio --}}
                                    <li>
                                        <button
                                            type="button"
                                            @click="handleTypeChange('commerce')"
                                            :class="isCommerceActive ? 'bg-amber-600/20 border border-amber-500/40 text-white' : 'hover:bg-white/5 text-zinc-300 hover:text-white'"
                                            class="w-full flex items-center justify-between px-3.5 py-3 rounded-xl transition-all text-left group"
                                        >
                                            <div class="flex items-center gap-3">
                                                <div :class="isCommerceActive ? 'bg-amber-600 text-white shadow-md shadow-amber-500/30' : 'bg-white/5 text-amber-400'" class="w-9 h-9 rounded-xl flex items-center justify-center">
                                                    <x-lucide-store class="w-4 h-4" />
                                                </div>
                                                <div>
                                                    <div class="text-sm font-bold flex items-center gap-1.5 text-amber-300">
                                                        <span>Solo Comercio</span>
                                                        <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-amber-500/20 text-amber-200" x-text="commerceCount"></span>
                                                    </div>
                                                    <div class="text-xs text-zinc-400">Tiendas, locales y restaurantes</div>
                                                </div>
                                            </div>
                                            <x-lucide-check class="w-4 h-4 text-amber-400" x-show="isCommerceActive" />
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- 2. Botón: Filtrar por Rubro --}}
                <button
                    type="button"
                    id="btn-filtrar-rubro"
                    @click="showCategoryDrawer = !showCategoryDrawer"
                    :class="showCategoryDrawer || activeCategory !== 'all'
                        ? 'bg-gradient-to-r from-brand to-brand-deep text-white border-primary/50 shadow-brand/25 scale-[1.02]'
                        : 'bg-raised text-white border-white/10 hover:border-white/20'"
                    class="flex items-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all duration-200 border shadow-lg"
                >
                    <x-lucide-sliders-horizontal class="w-4 h-4" x-bind:class="showCategoryDrawer || activeCategory !== 'all' ? 'text-white' : 'text-primary'" />
                    <span x-text="activeCategory !== 'all' ? `Rubro: ${categoryLabel(activeCategory)}` : 'Filtrar por Rubro'"></span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-black/35 font-black" x-text="availableCategoryCount"></span>
                    <x-lucide-chevron-down class="w-4 h-4 text-zinc-400 transition-transform duration-200" x-bind:class="showCategoryDrawer ? 'rotate-180 text-white' : ''" />
                </button>

            </div>
        </div>

        {{-- Collapsible Category Chips (Rubros) --}}
        <div x-show="showCategoryDrawer" x-cloak class="bg-surface border border-white/[0.08] rounded-2xl p-4 animate-in fade-in slide-in-from-top-2 duration-300">
            <div class="flex items-center justify-between mb-3 px-1 flex-wrap gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider" x-text="isServiceActive ? 'Rubros de Servicios' : isCommerceActive ? 'Rubros de Comercio' : 'Seleccionar Rubro Específico'"></span>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-white/10 text-zinc-300" x-text="`${availableCategoryCount} ${availableCategoryCount === 1 ? 'rubro disponible' : 'rubros disponibles'}`"></span>
                </div>

                <button
                    x-show="activeCategory !== 'all'"
                    @click="$store.directory.selectedCategory = null"
                    class="text-xs text-primary hover:underline font-bold flex items-center gap-1"
                >
                    <x-lucide-rotate-ccw class="w-3 h-3" />
                    <span x-text="isServiceActive ? 'Ver todos los servicios' : isCommerceActive ? 'Ver todos los comercios' : 'Ver todos los rubros'"></span>
                </button>
            </div>

            <div class="flex flex-wrap gap-2">
                {{-- "Todos" --}}
                <button
                    @click="$store.directory.selectedCategory = null"
                    :class="activeCategory === 'all'
                        ? 'bg-brand text-white shadow-md shadow-brand/25 scale-105'
                        : 'bg-raised text-zinc-300 hover:bg-field hover:text-white border border-white/5'"
                    class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all"
                >
                    <x-lucide-list class="w-4 h-4 mr-1.5" />
                    <span x-text="isServiceActive ? 'Todos los Servicios' : isCommerceActive ? 'Todos los Comercios' : 'Todos los Rubros'"></span>
                    <span :class="activeCategory === 'all' ? 'bg-black/30 text-white' : 'bg-white/10 text-zinc-400'" class="text-[10px] px-1.5 py-0.5 rounded-full font-black" x-text="categoryCount('all')"></span>
                </button>

                @foreach ($categories as $category)
                    @php
                        $categoryTone = match ($category->id) {
                            'comidas_rapidas', 'comidas_tipicas', 'panaderias' => 'tone-coral',
                            'belleza', 'hoteles' => 'tone-violet',
                            'veterinaria', 'droguerias' => 'tone-green',
                            'supermercados', 'ferreteria', 'maestros', 'electricistas' => 'tone-amber',
                            default => 'tone-teal',
                        };
                    @endphp
                    <button
                        x-show="categoryCount(@js($category->id)) > 0"
                        @click="$store.directory.selectedCategory = @js($category->id)"
                        :class="activeCategory === @js($category->id)
                            ? 'bg-brand text-white shadow-md shadow-brand/25 scale-105'
                            : 'bg-raised text-zinc-300 [&>svg]:text-primary hover:bg-field hover:text-white border border-white/5'"
                        class="{{ $categoryTone }} flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all"
                    >
                        <x-dynamic-component :component="'lucide-'.($category->icon ?: 'store')" class="w-4 h-4 mr-1.5" />
                        <span>{{ $category->label }}</span>
                        @isset($categorySponsors[$category->id])
                            <span class="text-[10px] font-semibold text-gold-ink" title="Categoría patrocinada">· {{ $categorySponsors[$category->id] }}</span>
                        @endisset
                        <span :class="activeCategory === @js($category->id) ? 'bg-black/30 text-white' : 'bg-white/10 text-zinc-400'" class="text-[10px] px-1.5 py-0.5 rounded-full font-black" x-text="categoryCount(@js($category->id))"></span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Active Filter Badges Bar --}}
        <div x-show="hasActiveFilters" x-cloak class="flex items-center gap-2 flex-wrap text-xs text-zinc-400 pt-1">
            <span class="font-semibold text-zinc-500">Filtros activos:</span>

            <span
                x-show="$store.directory.businessType !== 'all'"
                :class="isServiceActive ? 'bg-blue-900/40 border-blue-500/40 text-blue-200' : 'bg-amber-900/40 border-amber-500/40 text-amber-200'"
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-white font-semibold"
            >
                <span x-text="isServiceActive ? '🔧 Tipo: Servicios' : '🏪 Tipo: Comercios'"></span>
                <button @click="$store.directory.businessType = 'all'" class="hover:text-red-400 transition-colors ml-0.5" title="Quitar filtro">
                    <x-lucide-x class="w-3 h-3" />
                </button>
            </span>

            <span x-show="activeCategory !== 'all'" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand/15 border border-primary/40 text-orange-200 font-semibold">
                <span x-text="`Rubro: ${categoryLabel(activeCategory)}`"></span>
                <button @click="$store.directory.selectedCategory = null" class="hover:text-red-400 transition-colors ml-0.5" title="Quitar filtro">
                    <x-lucide-x class="w-3 h-3" />
                </button>
            </span>

            <span x-show="onlyVerified" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 font-semibold">
                Solo verificados
                <button @click="onlyVerified = false" class="hover:text-red-400 transition-colors ml-0.5" title="Quitar filtro">
                    <x-lucide-x class="w-3 h-3" />
                </button>
            </span>

            <span x-show="$store.directory.searchQuery" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/[0.08] border border-white/20 text-white font-semibold">
                <span x-text="`Búsqueda: &quot;${$store.directory.searchQuery}&quot;`"></span>
                <button @click="$store.directory.searchQuery = ''" class="hover:text-red-400 transition-colors ml-0.5" title="Quitar filtro">
                    <x-lucide-x class="w-3 h-3" />
                </button>
            </span>
        </div>
    </div>

    {{-- Main Content (Grid) --}}
    <div x-show="filteredBusinesses.length > 0" class="mb-0! grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-5 sm:gap-6 items-start">
        <template x-for="business in filteredBusinesses" :key="business.id">
            <x-business-card />
        </template>
    </div>
    <div x-show="filteredBusinesses.length === 0" x-cloak class="text-center py-16 bg-raised/60 rounded-3xl border border-white/10 p-8">
        <x-lucide-shield-check class="w-12 h-12 text-zinc-500 mx-auto mb-4" />
        <h3 class="text-xl font-bold text-white mb-2">No se encontraron establecimientos</h3>
        <p class="text-zinc-400 text-sm max-w-md mx-auto mb-6">
            No hay servicios o comercios que coincidan con los filtros seleccionados actualmente.
        </p>
        <button
            @click="resetFilters()"
            class="inline-flex items-center gap-2 bg-brand hover:bg-brand-deep text-white font-bold py-2.5 px-6 rounded-full text-sm transition-all shadow-[0_4px_16px_rgba(0,82,204,0.35)]"
        >
            <x-lucide-rotate-ccw class="w-4 h-4" />
            <span>Restablecer todos los filtros</span>
        </button>
    </div>

    {{-- Próximos eventos del municipio --}}
    @if ($nextEvents->isNotEmpty())
        <div class="space-y-4 pt-4">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-2xl font-black text-white tracking-tight flex items-center gap-2"><x-lucide-calendar class="tone-violet w-6 h-6 text-primary" /> Próximos eventos</h2>
                <a href="{{ route('tourism.index') }}#eventos" class="tone-green text-sm font-bold text-primary hover:underline">Ver la guía turística</a>
            </div>
            <div class="grid md:grid-cols-3 gap-4">
                @foreach ($nextEvents as $event)
                    <x-event-card :event="$event" />
                @endforeach
            </div>
        </div>
    @endif

    {{-- Aliados institucionales --}}
    @if ($allies->isNotEmpty())
        <div class="rounded-[1.75rem] border border-white/[0.08] bg-surface p-6">
            <p class="text-center text-[11px] font-black uppercase tracking-[0.2em] text-zinc-500 mb-4">Aliados de Servi-Go</p>
            <div class="flex flex-wrap items-center justify-center gap-x-10 gap-y-4">
                @foreach ($allies as $ally)
                    <a href="{{ $ally->url ?: '#' }}" @if ($ally->url) target="_blank" rel="noopener" @endif class="flex items-center gap-3 opacity-80 hover:opacity-100 transition-opacity">
                        @if ($ally->image)
                            <img src="{{ $ally->image }}" alt="{{ $ally->name }}" loading="lazy" class="h-10 w-auto max-w-[120px] object-contain" />
                        @endif
                        <span class="text-sm font-bold text-zinc-300">{{ $ally->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
