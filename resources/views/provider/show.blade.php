@extends('layouts.app')

@section('title', $business->name.' · Comercity')

@php
    $fullAddress = $business->address ?: 'Dirección principal en '.$business->location;
    $payments = $business->payment_methods ?? [];
    $catalogLabel = $business->catalogLabel();
@endphp

@section('content')
<div
    x-data="providerProfile({
        business: @js($businessData),
        reviews: @js($reviews),
        isOpen: @js((bool) $business->is_open),
        note: @js($business->availability_note),
        tab: @js(in_array(request('tab'), ['menu', 'reviews', 'gallery'], true) ? request('tab') : 'menu'),
        availabilityUrl: @js($isOwner ? route('provider.availability.update', $business) : null),
        editing: @js($showPanel),
    })"
>

    {{-- Panel del dueño (Mi Panel / Promociones) --}}
    @if ($isOwner)
        <div x-show="isEditing" x-cloak class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 relative pb-24">
            @include('provider.partials.dashboard')
        </div>
    @endif

    {{-- Perfil público (el dueño no lo ve aquí: usa "Vista del cliente" del encabezado) --}}
    @unless ($isOwner)
    <div x-show="!isEditing" class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 relative pb-24">
        {{-- Top Actions --}}
        <div class="flex justify-between items-center mb-2">
            <div class="flex items-center space-x-2">
                <a
                    href="{{ route('home') }}"
                    class="flex items-center space-x-2 text-sm font-bold text-gray-300 hover:text-white bg-field px-4 py-2 rounded-full border border-white/5 transition-colors"
                >
                    <x-lucide-arrow-left class="w-4 h-4" />
                    <span>Volver</span>
                </a>

                @unless ($isOwner)
                    <button
                        @click="$store.chat.open({ ...business })"
                        class="flex items-center space-x-2 text-xs sm:text-sm font-extrabold text-white bg-gradient-to-r from-brand to-brand-deep hover:opacity-95 px-4 py-2 rounded-full border border-white/20 shadow-lg shadow-brand/25 transition-all"
                    >
                        <x-lucide-bot class="w-4 h-4" />
                        <span>Preguntar al asistente</span>
                    </button>
                @endunless
            </div>

            <div class="flex items-center space-x-2">
                @if ($isOwner)
                    <button
                        @click="isInboxOpen = true"
                        class="flex items-center space-x-1.5 text-xs sm:text-sm font-extrabold text-white bg-[#00c853] hover:bg-[#00e676] px-3.5 py-2 rounded-full border border-green-500/30 shadow-md transition-all gap-1"
                        title="Bandeja de mensajes de clientes"
                    >
                        <x-lucide-message-square class="w-3.5 h-3.5" />
                        <span class="hidden sm:inline">Inbox Clientes</span>
                    </button>
                    <button
                        @click="isAvailabilityModalOpen = true"
                        class="flex items-center space-x-1.5 text-xs sm:text-sm font-extrabold text-primary bg-brand/10 hover:bg-brand/20 px-3.5 py-2 rounded-full border border-primary/30 shadow-md transition-all gap-1"
                        title="Configurar si el negocio está disponible hoy y disponibilidad de platos o artículos"
                    >
                        <x-lucide-power class="w-3.5 h-3.5" />
                        <span class="hidden sm:inline">Disponibilidad & Stock</span>
                        <span class="sm:hidden">Stock</span>
                    </button>
                    <button
                        @click="isEditing = true"
                        class="flex items-center space-x-1.5 text-xs sm:text-sm font-extrabold text-blue-400 bg-blue-400/10 hover:bg-blue-400/20 px-3.5 py-2 rounded-full border border-blue-400/30 shadow-md transition-all gap-1"
                    >
                        <x-lucide-store class="w-3.5 h-3.5" />
                        <span>Mi Panel</span>
                    </button>
                @endif
                <button @click="openQr()" class="flex items-center space-x-2 text-sm font-bold text-primary bg-brand/10 px-4 py-2 rounded-full border border-primary/20 hover:bg-brand/20 transition-colors">
                    <x-lucide-qr-code class="w-4 h-4" />
                    <span>QR</span>
                </button>
                <button
                    @click="$store.favorites.toggle(business.id)"
                    :class="isFavorite
                        ? 'bg-[#ff0055] text-white border border-[#ff0055]'
                        : 'bg-surface text-gray-400 border border-white/20 hover:border-[#ff0055]/50 hover:text-[#ff0055]'"
                    class="w-10 h-10 rounded-full flex items-center justify-center shadow-lg hover:scale-105 transition-all"
                    :title="isFavorite ? 'Quitar de favoritos' : 'Añadir a favoritos'"
                >
                    <x-lucide-heart class="w-5 h-5 transition-colors" x-bind:class="isFavorite ? 'fill-white' : ''" />
                </button>
            </div>
        </div>

        {{-- Main Profile Card --}}
        <div class="bg-surface rounded-3xl overflow-hidden shadow-2xl border border-white/5 relative">
            {{-- Foto de portada: nítida, sin difuminado encima --}}
            <div class="relative h-56 w-full overflow-hidden bg-raised sm:h-72 lg:h-96">
                @php($coverUrl = $business->image_banner ?: ($business->cover_image ?: '/images/hero_mirador_loma_panorama.webp'))
                <img decoding="async"
                    src="{{ \App\Support\Thumb::url($coverUrl, 1280) }}"
                    srcset="{{ \App\Support\Thumb::srcset($coverUrl, [640, 960, 1280]) }}"
                    sizes="(min-width: 1280px) 1200px, 100vw"
                    fetchpriority="high"
                    alt="Foto de portada de {{ $business->name }}"
                    onerror="this.onerror=null; this.removeAttribute('srcset'); this.src=@js($coverUrl)"
                    class="block h-full w-full object-cover object-center"
                />
                {{-- Sombra mínima solo arriba, para leer la etiqueta --}}
                <div class="pointer-events-none absolute inset-x-0 top-0 h-20 bg-gradient-to-b from-black/40 to-transparent"></div>
                <div class="absolute top-4 left-4 bg-[#000000]/65 backdrop-blur-md text-[#ffffff] px-3.5 py-1.5 rounded-full flex items-center space-x-2 text-xs font-bold shadow-md">
                    <span :class="isOpen ? 'bg-green-400' : 'bg-red-500'" class="w-2.5 h-2.5 rounded-full"></span>
                    <span x-text="isOpen ? 'Atendiendo hoy' : 'Cerrado hoy'"></span>
                </div>
            </div>

            {{-- Content Area --}}
            <div class="px-6 md:px-8 pb-8 relative z-10">

                {{-- Logo completo (sin recortar) y nombre --}}
                <div class="flex flex-col md:flex-row md:items-end gap-4 md:gap-6 -mt-14 md:-mt-16 mb-6 relative">
                    {{-- El cuadro se ensancha si el logo es ancho --}}
                    <div class="flex h-28 md:h-36 min-w-28 md:min-w-36 max-w-[18rem] w-max shrink-0 items-center justify-center overflow-hidden rounded-3xl border-4 border-surface bg-[#ffffff] shadow-xl z-20">
                        <img loading="lazy" decoding="async"
                            src="{{ \App\Support\Thumb::url($business->avatar, 320) }}"
                            alt="Logo de {{ $business->name }}"
                            onerror="this.src='/images/avatar.svg'"
                            class="h-full w-auto max-w-full object-contain p-1.5"
                        />
                    </div>
                    <div class="flex-1 md:pb-1 z-20">
                        <h1 class="text-3xl font-bold text-white leading-tight mb-2">
                            {{ $business->name }}
                        </h1>
                        <div class="flex items-center flex-wrap gap-2 text-sm">
                            @if ($business->isFeatured())
                                <div class="flex items-center px-2 py-0.5 rounded-full bg-gold text-black font-bold uppercase tracking-wider text-[10px]">
                                    <x-lucide-star class="w-3 h-3 mr-1 fill-current" />
                                    Destacado
                                </div>
                            @endif
                            @if ($business->verified)
                                <div class="flex items-center px-2 py-0.5 rounded-full bg-gold-ink/20 border border-gold-ink/40 text-gold-ink font-bold uppercase tracking-wider text-[10px]">
                                    <x-lucide-shield-check class="w-3 h-3 mr-1 fill-gold text-black" />
                                    Verificado
                                </div>
                            @endif
                            <span class="text-gray-400 font-medium">{{ $businessData['category'] }} • {{ $business->location }}</span>
                        </div>
                    </div>

                    {{-- Metrics Row --}}
                    <div class="flex space-x-3 z-20">
                        <button
                            type="button"
                            @click="activeTab = 'reviews'"
                            class="bg-black/50 hover:bg-black/80 border border-gold/30 hover:border-gold rounded-2xl p-3 flex flex-col items-center justify-center min-w-[95px] transition-all cursor-pointer group"
                            title="Ver reseñas y calificaciones"
                        >
                            <div class="flex items-center space-x-1 text-gold-ink font-bold text-lg group-hover:scale-105 transition-transform">
                                <x-lucide-star class="w-4 h-4 fill-gold" />
                                <span x-text="averageRating"></span>
                            </div>
                            <span class="text-[10px] text-gray-400 font-medium underline decoration-dotted" x-text="`(${reviews.length} opiniones)`"></span>
                        </button>

                        @if ($business->schedule)
                            <div class="tone-teal bg-brand/10 border border-primary/30 rounded-2xl p-3 flex flex-col items-center justify-center min-w-[90px] max-w-[220px]">
                                <div class="flex items-center space-x-1 text-primary font-bold text-sm text-center">
                                    <x-lucide-clock class="w-4 h-4 shrink-0" />
                                    <span>{{ $business->schedule }}</span>
                                </div>
                                <span class="text-[10px] text-primary/70">Horario</span>
                            </div>
                        @endif

                        <div class="bg-black/50 border border-white/5 rounded-2xl p-3 flex flex-col items-center justify-center min-w-[90px]">
                            <span class="text-white font-bold text-lg">{{ $contactsCount }}</span>
                            <span class="text-[10px] text-gray-500">Contactos (30 días)</span>
                        </div>
                    </div>
                </div>

                <p class="text-gray-300 text-sm md:text-base leading-relaxed mb-6 max-w-4xl">
                    {{ $business->description }}
                </p>

                {{-- Contacto directo: Comercity no intermedia la venta, conecta y mide los contactos --}}
                @unless ($isOwner)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6 max-w-3xl">
                        @if ($business->whatsappNumber())
                            <a href="https://wa.me/{{ $business->whatsappNumber() }}?text={{ rawurlencode('¡Hola '.$business->name.'! Los encontré en Comercity.') }}" target="_blank" rel="noopener"
                                x-contact="{ business: {{ $business->id }}, type: 'whatsapp' }"
                                class="flex items-center justify-center gap-2 py-3.5 rounded-2xl bg-[#25D366] hover:bg-[#1ebe5b] text-white font-extrabold shadow-lg shadow-[#25D366]/25 transition-colors">
                                <x-lucide-message-circle class="w-5 h-5" /> WhatsApp
                            </a>
                        @endif
                        @if ($business->phone)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $business->phone) }}"
                                x-contact="{ business: {{ $business->id }}, type: 'call' }"
                                class="flex items-center justify-center gap-2 py-3.5 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white font-extrabold shadow-lg shadow-blue-600/25 transition-colors">
                                <x-lucide-phone class="w-5 h-5" /> Llamar
                            </a>
                        @endif
                        <a href="{{ $business->directionsUrl() }}" target="_blank" rel="noopener"
                            x-contact="{ business: {{ $business->id }}, type: 'directions' }"
                            class="flex items-center justify-center gap-2 py-3.5 rounded-2xl bg-field border border-white/10 hover:border-primary/40 text-white font-extrabold transition-colors">
                            <x-lucide-navigation class="tone-green w-5 h-5 text-primary" /> Cómo llegar
                        </a>
                    </div>
                @endunless

                <div class="flex flex-col md:flex-row gap-4 mb-6">
                    <div class="bg-black/40 border border-white/5 rounded-xl p-4 flex items-center justify-between flex-1 gap-4">
                        <div class="flex items-center space-x-3">
                            <x-lucide-map-pin class="tone-green w-5 h-5 text-primary flex-shrink-0" />
                            <span class="text-sm text-gray-400"><span class="text-gray-300 font-medium">Ubicación:</span> {{ $fullAddress }}</span>
                        </div>
                        <a
                            href="{{ route('map') }}"
                            class="flex-shrink-0 bg-brand/10 hover:bg-brand/20 text-primary border border-primary/30 font-bold text-[10px] sm:text-xs px-3 py-2 rounded-lg transition-colors flex items-center gap-1.5"
                            title="Abrir mapa interactivo"
                        >
                            <x-lucide-map class="w-4 h-4" />
                            <span class="hidden sm:inline">Ver en mapa</span>
                        </a>
                    </div>

                    <div class="bg-black/40 border border-white/5 rounded-xl p-4 flex flex-col justify-center flex-1">
                        <span class="text-xs text-gray-500 font-bold uppercase tracking-widest mb-3 block">Medios de pago que recibe el negocio</span>
                        <div class="flex flex-wrap gap-3">
                            @if (in_array('nequi', $payments, true))
                                <div class="bg-[#190445] border border-[#400B96] px-3 py-2 rounded-xl flex items-center justify-center shadow-lg transition-transform hover:scale-105">
                                    <img loading="lazy" decoding="async" src="https://cdn.worldvectorlogo.com/logos/nequi.svg" alt="Nequi" class="h-4 object-contain brightness-0 invert" style="min-width: 60px" />
                                </div>
                            @endif
                            @if (in_array('daviplata', $payments, true))
                                <div class="bg-white keep-colors border-2 border-[#ED1C24] px-3 py-2 rounded-xl flex items-center justify-center shadow-lg transition-transform hover:scale-105">
                                    <img loading="lazy" decoding="async" src="https://cdn.worldvectorlogo.com/logos/daviplata.svg" alt="Daviplata" class="h-4 object-contain" style="min-width: 70px" />
                                </div>
                            @endif
                            @if (in_array('bancos', $payments, true))
                                <div class="bg-raised border border-blue-500/30 px-3 py-2 rounded-xl flex items-center justify-center gap-2 shadow-lg transition-transform hover:scale-105">
                                    <img loading="lazy" decoding="async" src="https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg" alt="Mastercard" class="h-4 object-contain" />
                                    <span class="text-gray-200 text-xs font-bold tracking-wide">Bancos</span>
                                </div>
                            @endif
                            @if (in_array('efectivo', $payments, true))
                                <div class="bg-gradient-to-r from-green-600 to-emerald-500 border border-green-400 px-3 py-2 rounded-xl flex items-center justify-center gap-2 shadow-lg transition-transform hover:scale-105">
                                    <span class="text-lg leading-none drop-shadow-sm">💵</span>
                                    <span class="text-white text-xs font-bold tracking-wide drop-shadow-md">Efectivo</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Unavailable Business Notice Banner --}}
            <div x-show="!isOpen" x-cloak class="mx-6 md:mx-8 mb-6 bg-red-500/10 border border-red-500/30 p-4 rounded-2xl flex items-start space-x-3 animate-in fade-in">
                <x-lucide-alert-triangle class="w-5 h-5 text-red-400 flex-shrink-0 mt-0.5" />
                <div>
                    <span class="font-extrabold text-xs text-red-400 block uppercase tracking-wider">
                        Comercio no disponible por el día de hoy
                    </span>
                    <p class="text-xs text-gray-300 mt-1 leading-relaxed" x-text="note || 'Este comercio o prestador ha pausado la atención hoy. Puedes consultar su catálogo o escribirle por WhatsApp para cuando reanude servicio.'"></p>
                </div>
            </div>
        </div>

        {{-- Active Promotions --}}
        @if ($promotions->isNotEmpty())
            <div class="mb-6 animate-in fade-in slide-in-from-top-4">
                <div class="flex items-center gap-2 mb-4">
                    <div class="tone-coral bg-brand/20 p-2 rounded-full">
                        <x-lucide-megaphone class="w-5 h-5 text-primary" />
                    </div>
                    <h3 class="text-xl font-black text-white tracking-tight">Promociones Activas (24h)</h3>
                </div>
                <div class="flex flex-col gap-4">
                    @foreach ($promotions as $promo)
                        <div id="promo-{{ $promo->id }}" class="w-full bg-gradient-to-br {{ $promo->color }} p-6 rounded-3xl flex flex-col md:flex-row items-center justify-between shadow-2xl border-[3px] border-white/10 relative overflow-hidden group animate-neon-pulse">
                            <div class="absolute top-0 right-0 w-48 h-48 bg-white/10 rounded-full blur-3xl -mr-10 -mt-10 group-hover:bg-white/20 transition-colors"></div>

                            <div class="flex flex-col md:flex-row items-center gap-6 relative z-10 w-full">
                                <img loading="lazy" decoding="async" src="{{ $promo->image }}" class="w-32 h-32 rounded-2xl object-cover shadow-2xl border-4 border-white/20 bg-black/50" alt="promo" />

                                <div class="text-white text-center md:text-left flex-1">
                                    <h4 class="font-black text-3xl leading-none mb-3 drop-shadow-md">{{ $promo->title }}</h4>
                                    <p class="text-sm text-white/90 leading-relaxed font-medium drop-shadow-sm mb-4 max-w-lg">{{ $promo->description }}</p>
                                    <div class="text-xs font-bold bg-white keep-colors text-black px-3 py-1.5 rounded-full inline-flex items-center gap-1 shadow-md">
                                        ⏱️ Quedan {{ $promo->hoursLeft() }}h
                                    </div>
                                </div>

                                @if (! $isOwner && $business->whatsappNumber())
                                    <div class="mt-4 md:mt-0 flex-shrink-0 relative z-10">
                                        <a
                                            href="https://wa.me/{{ $business->whatsappNumber() }}?text={{ rawurlencode('¡Hola '.$business->name.'! Vengo por la promoción "'.$promo->title.'" que vi en Comercity.') }}"
                                            target="_blank"
                                            rel="noopener"
                                            x-contact="{ business: {{ $business->id }}, type: 'whatsapp' }"
                                            class="bg-white keep-colors text-black hover:bg-gray-100 font-extrabold px-6 py-4 rounded-2xl shadow-xl flex items-center gap-2 transition-transform hover:scale-105"
                                        >
                                            <x-lucide-message-circle class="w-5 h-5 text-[#25D366]" /> ¡Lo quiero!
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Tabs --}}
        <div class="flex space-x-6 border-b border-white/5 pb-1 mt-4">
            <button
                @click="activeTab = 'menu'"
                :class="activeTab === 'menu' ? 'text-gold-ink border-gold' : 'text-gray-500 border-transparent hover:text-gray-300'"
                class="flex items-center space-x-2 pb-3 border-b-2 font-bold text-sm transition-all"
            >
                <div :class="activeTab === 'menu' ? 'bg-gold text-black' : ''" class="px-4 py-1.5 rounded-full">
                    {{ $catalogLabel }} ({{ $business->products->count() }})
                </div>
            </button>
            <button
                @click="activeTab = 'reviews'"
                :class="activeTab === 'reviews' ? 'text-primary border-primary' : 'text-gray-500 border-transparent hover:text-gray-300'"
                class="flex items-center space-x-2 pb-3 border-b-2 font-bold text-sm transition-all"
            >
                <div :class="activeTab === 'reviews' ? 'bg-brand text-white shadow-md shadow-brand/25' : ''" class="px-4 py-1.5 rounded-full flex items-center gap-1.5">
                    <x-lucide-star class="w-3.5 h-3.5" x-bind:class="activeTab === 'reviews' ? 'fill-white' : 'fill-gold text-gold-ink'" />
                    <span x-text="`Reseñas & Calificaciones (${reviews.length})`"></span>
                </div>
            </button>
            <button
                @click="activeTab = 'gallery'"
                :class="activeTab === 'gallery' ? 'text-primary border-primary' : 'text-gray-500 border-transparent hover:text-gray-300'"
                class="flex items-center space-x-2 pb-3 border-b-2 font-bold text-sm transition-all"
            >
                <div :class="activeTab === 'gallery' ? 'bg-brand text-white shadow-md shadow-brand/25' : ''" class="px-4 py-1.5 rounded-full flex items-center gap-1.5">
                    <span>📸</span>
                    <span>Galería ({{ count($business->gallery ?? []) }})</span>
                </div>
            </button>
        </div>

        {{-- Content: Products Tab --}}
        <div x-show="activeTab === 'menu'" class="mb-0! animate-in fade-in duration-300">
            @if ($isOwner)
                <div class="mb-4 flex justify-end">
                    <button
                        @click="alert('Función de añadir producto en construcción. Próximamente podrás subir fotos y descripciones de nuevos productos.')"
                        class="bg-green-500/10 text-green-400 border border-green-500/30 hover:bg-green-500/20 font-bold px-4 py-2 rounded-xl text-sm transition-colors flex items-center gap-2"
                    >
                        <span>+ Añadir Producto / Servicio</span>
                    </button>
                </div>
            @endif
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
                @foreach ($business->products as $product)
                    <x-product-card :product="$product" :business="$business" :is-owner="$isOwner" />
                @endforeach
            </div>
        </div>

        {{-- Content: Gallery Tab --}}
        <div x-show="activeTab === 'gallery'" x-cloak class="mb-0! space-y-6 animate-in fade-in duration-300">
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @forelse ($business->gallery ?? [] as $index => $image)
                    <div @click="selectedGalleryImage = @js($image)" class="aspect-square rounded-2xl overflow-hidden bg-field border border-white/10 shadow-lg group relative cursor-pointer">
                        <img loading="lazy" decoding="async" src="{{ $image }}" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110" alt="Galería {{ $index + 1 }}" />
                        <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center">
                            <span class="text-white font-bold bg-black/50 px-3 py-1 rounded-full border border-white/20 text-xs">Ver foto</span>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-center py-12 bg-surface rounded-3xl border border-white/5">
                        <span class="text-4xl block mb-2">📸</span>
                        <h3 class="text-xl font-bold text-white mb-1">Sin fotos</h3>
                        <p class="text-gray-400">Este negocio aún no ha subido fotos a su galería.</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Content: Reviews Tab --}}
        <div x-show="activeTab === 'reviews'" x-cloak class="mb-0! space-y-6 animate-in fade-in duration-300">
            @include('provider.partials.reviews')
        </div>

        {{-- Image Expansion Modal --}}
        <div x-show="selectedGalleryImage" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 backdrop-blur-md animate-in fade-in p-4 sm:p-8" @click="selectedGalleryImage = null">
            <button
                @click="selectedGalleryImage = null"
                class="absolute top-6 right-6 w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors border border-white/20 shadow-2xl z-50"
            >
                <x-lucide-x class="w-6 h-6" />
            </button>
            <div class="max-w-5xl max-h-[90vh] w-full h-full flex items-center justify-center relative" @click.stop>
                <img loading="lazy" decoding="async" :src="selectedGalleryImage" alt="Expanded view" class="max-w-full max-h-[90vh] object-contain rounded-2xl shadow-[0_0_50px_rgba(0,0,0,0.5)] border border-white/10" />
            </div>
        </div>
    </div>

    @endunless

    {{-- QR del perfil: fuera de las dos vistas para que abra igual desde el panel o desde el perfil --}}
    <div x-show="isQrModalOpen" x-cloak class="mb-0! fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm animate-in fade-in">
        <div class="bg-surface w-full max-w-sm rounded-3xl p-6 shadow-2xl border border-white/10 relative text-center">
            <button
                @click="isQrModalOpen = false"
                class="absolute top-4 right-4 w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 text-gray-400 hover:text-white flex items-center justify-center transition-colors"
            >
                <x-lucide-x class="w-5 h-5" />
            </button>
            <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-brand/20 flex items-center justify-center">
                <x-lucide-qr-code class="w-8 h-8 text-primary" />
            </div>
            <h3 class="text-xl font-bold text-white mb-2">QR del perfil</h3>
            <p class="text-sm text-gray-400 mb-6">Escanéalo para abrir el perfil de {{ $business->name }}. {{ $isOwner ? 'Descárgalo e imprímelo para tu local o tus volantes.' : '' }}</p>
            <div class="bg-white keep-colors p-3 rounded-2xl mx-auto w-52 h-52 flex items-center justify-center">
                <img x-show="qrDataUrl" :src="qrDataUrl" alt="Código QR del perfil" class="w-full h-full" />
                <div x-show="!qrDataUrl" class="w-8 h-8 border-4 border-zinc-200 border-t-primary rounded-full animate-spin"></div>
            </div>
            <a :href="qrDataUrl" download="qr-{{ \Illuminate\Support\Str::slug($business->name) }}.png"
                class="mt-5 inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-brand text-white text-sm font-bold">
                <x-lucide-download class="w-4 h-4" /> Descargar QR
            </a>
            @if ($isOwner)
                <p class="mt-4 text-xs text-gray-500">¿Quieres una placa o stickers impresos? <a href="{{ route('advertise') }}#servicios" class="text-primary font-bold">Pídelos a Comercity</a>.</p>
            @endif
        </div>
    </div>

    @if ($isOwner)
        @include('provider.partials.availability-modal')
        <x-provider-inbox-modal :items="$inbox" open="isInboxOpen" />
    @endif
</div>
@endsection
