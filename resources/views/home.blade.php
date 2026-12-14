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
        ['label' => 'Y mucho<br>más...', 'aria' => 'Ver todas las categorías', 'icon' => 'lucide-package', 'tone' => 'tone-violet', 'type' => 'all', 'category' => null],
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
                    {{-- Solo se descarga la foto que se ve (y la siguiente, justo antes de mostrarse) --}}
                    @php
                        $heroImage = \App\Support\Thumb::url('/'.$slide['image'], 1280);
                        $heroSrcset = \App\Support\Thumb::srcset('/'.$slide['image'], [640, 960, 1280]);
                    @endphp
                    <img
                        @if ($index === 0)
                            src="{{ $heroImage }}" srcset="{{ $heroSrcset }}" fetchpriority="high"
                        @else
                            x-bind:src="ready.includes({{ $index }}) ? @js($heroImage) : null"
                            x-bind:srcset="ready.includes({{ $index }}) ? @js($heroSrcset) : null"
                        @endif
                        sizes="(min-width: 1280px) 1280px, 100vw"
                        alt="{{ $slide['alt'] }}"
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

                    {{-- Quien ya tiene negocio no necesita registrar otro --}}
                    @unless (auth()->user()?->businesses()->exists() && ! request()->boolean('vista_previa'))
                    <span class="hidden h-14 w-px bg-white/20 sm:block" aria-hidden="true"></span>

                    <a
                        href="{{ route('business.register') }}"
                        class="inline-flex min-h-12 flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-full bg-gradient-to-r from-brand-deep to-brand px-5 py-3 text-sm font-black text-white shadow-[0_0_24px_rgba(0,82,204,0.35)] dark:shadow-[0_0_24px_rgba(91,155,245,0.25)] transition hover:scale-[1.03] hover:shadow-[0_0_30px_rgba(0,82,204,0.5)] dark:hover:shadow-[0_0_30px_rgba(91,155,245,0.4)] active:scale-95 sm:flex-none sm:px-7 sm:text-base"
                    >
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white keep-colors text-brand">
                            <x-lucide-plus class="h-4 w-4" aria-hidden="true" />
                        </span>
                        Registrar mi negocio
                        <x-lucide-chevron-right class="h-4 w-4" aria-hidden="true" />
                    </a>
                    @endunless
                </div>
            </div>
        </div>
    </div>

    {{-- Animated Business Ad Banner (Vitrina Comercial Comercity) --}}
    <x-business-ad-banner :ads="$bannerAds" />

    {{-- Patrocinadores de la portada (contratos con empresas de la región) --}}
    @if ($homeSponsors->isNotEmpty())
        <div class="grid gap-4 {{ $homeSponsors->count() > 1 ? 'md:grid-cols-2' : '' }}">
            @foreach ($homeSponsors as $sponsor)
                <a href="{{ $sponsor->url ?: '#' }}" @if ($sponsor->url) target="_blank" rel="noopener sponsored" @endif
                    class="dark group relative flex min-h-[140px] items-center overflow-hidden rounded-[1.75rem] border border-white/10 bg-zinc-950 p-6 shadow-xl">
                    @if ($sponsor->image)
                        <img src="{{ \App\Support\Thumb::url($sponsor->image, 1280) }}" alt="{{ $sponsor->name }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-60 transition-transform duration-700 group-hover:scale-105" />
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
                        class="promo-card dark relative rounded-[1.75rem] overflow-hidden p-6 bg-gradient-to-br {{ $promo['color'] }} border {{ $promo['border'] ?: 'border-white/10' }} shadow-xl flex items-center justify-between group hover:scale-[1.02] transition-transform duration-200 min-h-[235px]"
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
                                src="{{ \App\Support\Thumb::url($promo['image'], 640) }}"
                                alt="{{ $promo['title'] }}"
                                loading="lazy" decoding="async"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                style="mask-image: linear-gradient(to right, transparent 0%, black 35%); -webkit-mask-image: linear-gradient(to right, transparent 0%, black 35%)"
                            />
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Directorio en mapa: tarjeta con mapa ilustrado de la zona --}}
    <div class="w-full">
        <div class="tone-green relative flex w-full flex-col overflow-hidden rounded-[1.75rem] border border-white/[0.08] bg-surface shadow-2xl md:min-h-[230px] md:flex-row">

            {{-- Texto, datos y botón --}}
            <div class="relative z-10 flex flex-col justify-center gap-5 p-6 sm:p-8 md:w-[46%] md:pr-0">
                <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-primary/25 bg-brand/10 px-3 py-1 text-[11px] font-black uppercase tracking-widest text-primary">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-brand opacity-60"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-brand"></span>
                    </span>
                    Mapa interactivo
                </span>

                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand to-brand-deep text-white shadow-lg shadow-brand/30">
                        <x-lucide-map class="h-6 w-6" stroke-width="2.2" aria-hidden="true" />
                    </div>
                    <div>
                        <h3 class="text-xl font-black leading-tight tracking-tight text-white sm:text-2xl">
                            Directorio en mapa
                        </h3>
                        <p class="mt-1 text-sm text-zinc-400">
                            Ubica los negocios de <span class="font-semibold text-zinc-300" x-text="$store.directory.location === 'Todo Huila' ? 'el Huila' : $store.directory.location">{{ $location }}</span> y descubre cuáles tienes más cerca.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        @click="showMap = !showMap"
                        x-bind:aria-expanded="showMap ? 'true' : 'false'"
                        class="group inline-flex items-center justify-center gap-2 rounded-full bg-brand px-6 py-3 text-sm font-bold text-white shadow-lg shadow-brand/30 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-deep"
                    >
                        <x-lucide-navigation class="h-4 w-4 fill-white text-white" aria-hidden="true" />
                        <span x-text="showMap ? 'Ocultar mapa' : 'Explorar mapa'">Explorar mapa</span>
                        <x-lucide-chevron-right class="h-4 w-4 transition-transform group-hover:translate-x-0.5" x-bind:class="showMap && 'rotate-90'" aria-hidden="true" />
                    </button>

                    <div class="flex items-center divide-x divide-white/10 rounded-2xl border border-white/[0.08] bg-raised px-1 py-1.5">
                        <div class="px-3 text-center">
                            <div class="text-lg font-black leading-none text-primary" x-text="totalCount">{{ count($businesses) }}</div>
                            <div class="mt-0.5 text-[10px] font-semibold uppercase tracking-wide text-zinc-400">Negocios</div>
                        </div>
                        <div class="px-3 text-center">
                            <div class="text-lg font-black leading-none text-primary" x-text="availableCategoryCount">0</div>
                            <div class="mt-0.5 text-[10px] font-semibold uppercase tracking-wide text-zinc-400">Categorías</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mapa ilustrado de la zona --}}
            <div class="relative h-48 w-full overflow-hidden md:absolute md:inset-y-0 md:right-0 md:h-auto md:w-[62%] [mask-image:linear-gradient(180deg,transparent,#000_30%)] md:[mask-image:linear-gradient(90deg,transparent,#000_28%)]" aria-hidden="true">
                <svg class="absolute inset-0 h-full w-full" viewBox="0 0 640 260" preserveAspectRatio="xMidYMid slice" fill="none">
                    <rect width="640" height="260" class="fill-[#e9eff7] dark:fill-[#121212]" />
                    {{-- Cuadras --}}
                    <g class="fill-[#dde6f1] dark:fill-[#1a1a1a]">
                        @foreach ([[150,20,70,48],[236,20,86,48],[338,20,64,48],[150,84,70,56],[236,84,86,56],[338,84,64,56],[418,84,80,56],[150,156,70,52],[236,156,86,52],[338,156,64,52],[418,156,80,52],[514,84,72,56],[514,156,72,52],[418,20,80,48],[514,20,72,48],[150,224,70,40],[236,224,86,40],[338,224,64,40]] as [$x,$y,$w,$h])
                            <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="6" />
                        @endforeach
                    </g>
                    {{-- Parque y embalse --}}
                    <rect x="236" y="84" width="86" height="56" rx="6" class="fill-[#cdebd8] dark:fill-[#17291f]" />
                    <circle cx="262" cy="104" r="7" class="fill-[#a8dcbc] dark:fill-[#1f3a2b]" />
                    <circle cx="296" cy="120" r="9" class="fill-[#a8dcbc] dark:fill-[#1f3a2b]" />
                    <path d="M0 150 C40 140 70 170 110 190 S150 250 130 260 L0 260 Z" class="fill-[#bcd8f5] dark:fill-[#14263a]" />
                    <path d="M600 0 C590 30 620 60 640 70 L640 0 Z" class="fill-[#bcd8f5] dark:fill-[#14263a]" />
                    {{-- Calles --}}
                    <g class="stroke-[#ffffff] dark:stroke-[#262626]" stroke-linecap="round">
                        <path d="M128 0 V260 M228 0 V260 M330 0 V260 M410 0 V260 M506 0 V260 M600 80 V260" stroke-width="6" />
                        <path d="M128 76 H640 M128 148 H640 M128 216 H460" stroke-width="6" />
                    </g>
                    {{-- Vía principal --}}
                    <path d="M60 0 C90 60 110 110 200 122 S420 110 470 150 S560 250 640 236" class="stroke-[#b9cbe3] dark:stroke-[#33415a]" stroke-width="10" stroke-linecap="round" />
                    <path d="M60 0 C90 60 110 110 200 122 S420 110 470 150 S560 250 640 236" class="stroke-[#ffffff] dark:stroke-[#55657d]" stroke-width="3" stroke-dasharray="10 10" stroke-linecap="round" />
                    {{-- Ruta hacia el centro --}}
                    <path d="M204 190 C260 190 300 150 372 120" class="stroke-brand" stroke-width="3" stroke-dasharray="2 8" stroke-linecap="round" />
                </svg>

                {{-- Pines de negocios --}}
                @foreach ([['22%', '40%', 'bg-[#0369a1]', 'lucide-store'], ['72%', '30%', 'bg-[#0f766e]', 'lucide-wrench'], ['30%', '82%', 'bg-[#4338ca]', 'lucide-utensils'], ['78%', '74%', 'bg-[#6d28d9]', 'lucide-package']] as [$top, $left, $pinColor, $icon])
                    <div class="absolute -translate-x-1/2 -translate-y-full" style="top: {{ $top }}; left: {{ $left }}">
                        <div class="map-pin keep-colors flex h-8 w-8 rotate-45 items-center justify-center rounded-full rounded-br-none {{ $pinColor }} shadow-lg shadow-black/20 ring-2 ring-white">
                            <x-dynamic-component :component="$icon" class="h-4 w-4 -rotate-45 text-white" />
                        </div>
                    </div>
                @endforeach

                {{-- Pin principal con la ubicación --}}
                <div class="absolute left-[58%] top-[46%] flex -translate-x-1/2 -translate-y-1/2 items-center">
                    <div class="relative flex items-center justify-center">
                        <div class="absolute h-20 w-20 rounded-full bg-brand/20 animate-pulse"></div>
                        <div class="absolute h-11 w-11 rounded-full border-2 border-brand/50 animate-ping"></div>
                        <div class="relative flex h-10 w-10 items-center justify-center rounded-full bg-brand shadow-xl shadow-brand/40 ring-4 ring-white keep-colors">
                            <x-lucide-map-pin class="h-5 w-5 text-white" />
                        </div>
                    </div>
                    <div class="ml-3 flex items-center gap-1.5 whitespace-nowrap rounded-full border border-white/10 bg-surface/95 px-3 py-1.5 text-xs font-bold text-white shadow-xl backdrop-blur">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        <span x-text="$store.directory.location === 'Todo Huila' ? 'Huila' : $store.directory.location">{{ $location }}</span>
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
                            ? 'bg-gradient-to-r from-sky-800 to-sky-700 text-white border-sky-400/50 shadow-sky-500/25 scale-[1.02]'
                            : 'bg-raised text-white border-white/10 hover:border-white/20'"
                        class="flex items-center gap-2.5 px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all duration-200 border shadow-lg"
                    >
                        <x-lucide-wrench class="w-4 h-4 text-blue-300" x-show="isServiceActive" />
                        <x-lucide-store class="w-4 h-4 text-sky-300" x-show="isCommerceActive" />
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
                                            :class="isCommerceActive ? 'bg-sky-600/20 border border-sky-500/40 text-white' : 'hover:bg-white/5 text-zinc-300 hover:text-white'"
                                            class="w-full flex items-center justify-between px-3.5 py-3 rounded-xl transition-all text-left group"
                                        >
                                            <div class="flex items-center gap-3">
                                                <div :class="isCommerceActive ? 'bg-sky-600 text-white shadow-md shadow-sky-500/30' : 'bg-white/5 text-sky-400'" class="w-9 h-9 rounded-xl flex items-center justify-center">
                                                    <x-lucide-store class="w-4 h-4" />
                                                </div>
                                                <div>
                                                    <div class="text-sm font-bold flex items-center gap-1.5 text-sky-300">
                                                        <span>Solo Comercio</span>
                                                        <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-sky-500/20 text-sky-200" x-text="commerceCount"></span>
                                                    </div>
                                                    <div class="text-xs text-zinc-400">Tiendas, locales y restaurantes</div>
                                                </div>
                                            </div>
                                            <x-lucide-check class="w-4 h-4 text-sky-400" x-show="isCommerceActive" />
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- 2. Botón: Filtrar por categoría --}}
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
                    <span x-text="activeCategory !== 'all' ? `Categoría: ${categoryLabel(activeCategory)}` : 'Filtrar por categoría'"></span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-black/35 font-black" x-text="availableCategoryCount"></span>
                    <x-lucide-chevron-down class="w-4 h-4 text-zinc-400 transition-transform duration-200" x-bind:class="showCategoryDrawer ? 'rotate-180 text-white' : ''" />
                </button>

            </div>
        </div>

        {{-- Collapsible Category Chips (categorías) --}}
        <div x-show="showCategoryDrawer" x-cloak class="bg-surface border border-white/[0.08] rounded-2xl p-4 animate-in fade-in slide-in-from-top-2 duration-300">
            <div class="flex items-center justify-between mb-3 px-1 flex-wrap gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider" x-text="isServiceActive ? 'Categorías de servicios' : isCommerceActive ? 'Categorías de comercio' : 'Elige una categoría'"></span>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-white/10 text-zinc-300" x-text="`${availableCategoryCount} ${availableCategoryCount === 1 ? 'categoría disponible' : 'categorías disponibles'}`"></span>
                </div>

                <button
                    x-show="activeCategory !== 'all'"
                    @click="$store.directory.selectedCategory = null"
                    class="text-xs text-primary hover:underline font-bold flex items-center gap-1"
                >
                    <x-lucide-rotate-ccw class="w-3 h-3" />
                    <span x-text="isServiceActive ? 'Ver todos los servicios' : isCommerceActive ? 'Ver todos los comercios' : 'Ver todas las categorías'"></span>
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
                    <span x-text="isServiceActive ? 'Todos los Servicios' : isCommerceActive ? 'Todos los Comercios' : 'Todas las categorías'"></span>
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
                :class="isServiceActive ? 'bg-blue-900/40 border-blue-500/40 text-blue-200' : 'bg-sky-900/40 border-sky-500/40 text-sky-200'"
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-white font-semibold"
            >
                <span x-text="isServiceActive ? '🔧 Tipo: Servicios' : '🏪 Tipo: Comercios'"></span>
                <button @click="$store.directory.businessType = 'all'" class="hover:text-red-400 transition-colors ml-0.5" title="Quitar filtro">
                    <x-lucide-x class="w-3 h-3" />
                </button>
            </span>

            <span x-show="activeCategory !== 'all'" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand/15 border border-primary/40 text-sky-200 font-semibold">
                <span x-text="`Categoría: ${categoryLabel(activeCategory)}`"></span>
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
            class="inline-flex items-center gap-2 bg-brand hover:bg-brand-deep text-white font-bold py-2.5 px-6 rounded-full text-sm transition-all shadow-[0_4px_16px_rgba(0,82,204,0.35)] dark:shadow-none"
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
            <p class="text-center text-[11px] font-black uppercase tracking-[0.2em] text-zinc-500 mb-4">Aliados de Comercity</p>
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
