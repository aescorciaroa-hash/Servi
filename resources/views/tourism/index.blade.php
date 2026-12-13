@extends('layouts.app')

@section('title', 'Guía turística de Yaguará · Servi-Go')

@section('content')
<div class="space-y-8 pb-12">
    {{-- Portada --}}
    <div class="dark relative overflow-hidden rounded-[2rem] border border-white/10 bg-zinc-950 min-h-[320px] flex items-end shadow-2xl">
        <img src="{{ asset('images/hero_muelle_puerto_yaguara.webp') }}" alt="Muelle de Puerto Yaguará" class="absolute inset-0 h-full w-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-t from-black via-black/50 to-transparent"></div>
        <div class="relative p-7 sm:p-10 max-w-2xl">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-black uppercase tracking-[0.2em] text-[#ffb020]"><x-lucide-tree-palm class="w-4 h-4" /> Guía turística</span>
            <h1 class="mt-2 text-3xl sm:text-5xl font-black text-white tracking-tight">Vive Yaguará</h1>
            <p class="mt-3 text-sm sm:text-base text-white/85">La represa de Betania, el Yaguarasaurus, la Cueva Rica y la mejor comida típica del Huila. Reserva directo por WhatsApp con tu código Servi-Go.</p>
        </div>
    </div>

    {{-- Negocios turísticos por categoría --}}
    @foreach ($categories as $category)
        @php($items = $businesses[$category->id] ?? collect())
        @continue($items->isEmpty())
        <section class="space-y-4">
            <h2 class="text-2xl font-black text-white tracking-tight flex items-center gap-2">
                <x-dynamic-component :component="'lucide-'.($category->icon ?: 'store')" class="w-6 h-6 text-[#ff6b00]" />
                {{ $category->label }}
            </h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($items as $business)
                    <article class="flex flex-col overflow-hidden rounded-[1.75rem] bg-surface border {{ $business->isFeatured() ? 'border-[#ff6b00]/50' : 'border-white/5' }} shadow-xl">
                        <a href="{{ route('provider.show', $business) }}" class="dark relative block h-48 bg-zinc-900">
                            <img src="{{ $business->cover_image ?: $business->avatar }}" alt="{{ $business->name }}" loading="lazy" class="h-full w-full object-cover" />
                            <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent"></div>
                            <div class="absolute bottom-3 left-4 right-4 flex items-center justify-between">
                                <span class="flex items-center gap-1 text-sm font-black text-white"><x-lucide-star class="w-4 h-4 fill-[#ffcc00] text-[#ffcc00]" /> {{ number_format((float) $business->rating, 1) }}</span>
                                @if ($business->isFeatured())
                                    <span class="px-2.5 py-1 rounded-full bg-[#ff6b00] text-white text-[10px] font-black uppercase">Destacado</span>
                                @elseif ($business->verified)
                                    <span class="px-2.5 py-1 rounded-full bg-black/60 border border-[#ffcc00]/50 text-[#ffcc00] text-[10px] font-black uppercase">Verificado</span>
                                @endif
                            </div>
                        </a>
                        <div class="flex-1 p-5 flex flex-col">
                            <h3 class="text-lg font-extrabold text-white">{{ $business->name }}</h3>
                            <p class="mt-1 text-sm text-zinc-400 line-clamp-2">{{ $business->description }}</p>
                            <p class="mt-2 text-xs text-zinc-500 flex items-center gap-1"><x-lucide-map-pin class="w-3.5 h-3.5" /> {{ $business->address ?: $business->location }}</p>
                            <div class="mt-auto pt-4 grid grid-cols-2 gap-2">
                                @if ($business->whatsappNumber())
                                    <a href="{{ route('tourism.referral', $business) }}" target="_blank" rel="noopener" class="py-2.5 rounded-xl bg-[#25D366] hover:bg-[#1ebe5b] text-white text-sm font-extrabold flex items-center justify-center gap-1.5">
                                        <x-lucide-message-circle class="w-4 h-4" /> Reservar
                                    </a>
                                @endif
                                <a href="{{ $business->directionsUrl() }}" target="_blank" rel="noopener" x-contact="{ business: {{ $business->id }}, type: 'directions' }" class="py-2.5 rounded-xl bg-field border border-white/10 text-white text-sm font-bold flex items-center justify-center gap-1.5 {{ $business->whatsappNumber() ? '' : 'col-span-2' }}">
                                    <x-lucide-navigation class="w-4 h-4 text-[#ff6b00]" /> Cómo llegar
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- Eventos --}}
    <section id="eventos" class="space-y-4 scroll-mt-28">
        <h2 class="text-2xl font-black text-white tracking-tight flex items-center gap-2"><x-lucide-calendar class="w-6 h-6 text-[#ff6b00]" /> Fiestas y eventos</h2>
        @if ($events->isEmpty())
            <div class="rounded-[1.75rem] border border-white/5 bg-surface py-12 text-center text-zinc-400 font-semibold">Pronto publicaremos los próximos eventos del municipio.</div>
        @else
            <div class="grid md:grid-cols-3 gap-4">
                @foreach ($events as $event)
                    <x-event-card :event="$event" />
                @endforeach
            </div>
        @endif
    </section>

    @if ($sponsors->isNotEmpty())
        <p class="text-center text-xs text-zinc-500">Con el apoyo de {{ $sponsors->pluck('name')->join(', ', ' y ') }}.</p>
    @endif
</div>
@endsection
