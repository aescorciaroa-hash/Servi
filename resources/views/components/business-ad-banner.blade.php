@props(['ads' => []])

{{-- Vitrina comercial con desplazamiento continuo: primero las pautas pagadas, luego los negocios verificados --}}
@if (count($ads) > 0)
    <section
        x-data="businessAdBanner"
        aria-label="Vitrina Comercial y Anuncios de Negocios"
        class="relative w-full rounded-2xl sm:rounded-3xl bg-[#090d16]/90 border border-white/[0.08] shadow-[0_8px_32px_rgba(0,0,0,0.5)] overflow-hidden backdrop-blur-xl group my-4 sm:my-6"
    >
        {{-- Top Bar: Live Status & Controls --}}
        <div class="flex items-center justify-between px-4 sm:px-6 py-2.5 sm:py-3 border-b border-white/[0.06] bg-black/25">
            <div class="flex items-center gap-2.5">
                {{-- Live indicator dot --}}
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#ff6b00] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#ff6b00]"></span>
                </span>
                <span class="text-[11px] sm:text-xs font-black uppercase tracking-wider text-white flex items-center gap-1.5">
                    <x-lucide-megaphone class="w-3.5 h-3.5 text-[#ff6b00]" />
                    Vitrina Comercial Servi-Go
                </span>
                <span class="hidden md:inline-block text-[10px] text-zinc-400 font-medium border-l border-white/10 pl-2.5">
                    Comercios & Servicios Destacados
                </span>
            </div>

            {{-- Action Controls: Pause/Play & Pautar --}}
            <div class="flex items-center gap-2 sm:gap-3">
                <button
                    type="button"
                    @click="isPaused = !isPaused"
                    :title="isPaused ? 'Reanudar desplazamiento' : 'Pausar desplazamiento'"
                    :aria-pressed="isPaused"
                    class="flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-white/5 hover:bg-white/10 text-zinc-300 hover:text-white border border-white/10 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#ff6b00]"
                >
                    <template x-if="isPaused">
                        <span class="contents">
                            <x-lucide-play class="w-3 h-3 text-[#ff6b00] fill-[#ff6b00]" />
                            <span class="hidden sm:inline">Reanudar</span>
                        </span>
                    </template>
                    <template x-if="!isPaused">
                        <span class="contents">
                            <x-lucide-pause class="w-3 h-3 text-zinc-300" />
                            <span class="hidden sm:inline">Pausar</span>
                        </span>
                    </template>
                </button>

                {{-- CTA Pautar mi negocio --}}
                <button
                    type="button"
                    @click="$store.promo.open()"
                    class="flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold text-white bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:from-[#ff7700] hover:to-[#ff5500] shadow-[0_2px_10px_rgba(255,107,0,0.35)] transition-all hover:scale-105 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#ff6b00]"
                >
                    <x-lucide-sparkles class="w-3 h-3" />
                    <span>Pautar aquí</span>
                </button>
            </div>
        </div>

        {{-- Marquee Track Container with Gradient Edge Vignettes --}}
        <div class="relative w-full py-4 sm:py-5 overflow-hidden">
            <div class="pointer-events-none absolute left-0 top-0 bottom-0 w-12 sm:w-24 bg-gradient-to-r from-[#090d16] via-[#090d16]/80 to-transparent z-20" aria-hidden="true"></div>
            <div class="pointer-events-none absolute right-0 top-0 bottom-0 w-12 sm:w-24 bg-gradient-to-l from-[#090d16] via-[#090d16]/80 to-transparent z-20" aria-hidden="true"></div>

            {{-- Continuous Marquee Track (Double set for seamless infinite 0% -> -50% loop) --}}
            <div
                :class="isPaused ? 'marquee-is-paused' : ''"
                class="animate-marquee-track flex gap-4 sm:gap-5 px-4"
                role="region"
                aria-live="polite"
            >
                @foreach ([...$ads, ...$ads] as $ad)
                    <a
                        href="{{ $ad['link'] }}"
                        class="group/card relative shrink-0 w-[290px] sm:w-[350px] p-3.5 sm:p-4 rounded-xl sm:rounded-2xl transition-all duration-300 bg-gradient-to-br from-[#121924] via-[#0e141e] to-[#0a0f16] border {{ $ad['cardBorder'] }} {{ $ad['glowShadow'] }} hover:-translate-y-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#ff6b00] block"
                    >
                        {{-- Card Top: Badges & Rating --}}
                        <div class="flex items-center justify-between mb-2.5">
                            <div class="flex items-center gap-1.5 overflow-hidden">
                                @if ($ad['isSponsored'])
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black tracking-wide bg-gradient-to-r from-[#ff6b00] to-[#ff3b00] text-white shadow-[0_2px_8px_rgba(255,107,0,0.5)]">
                                        <x-lucide-flame class="w-3 h-3 fill-white" />
                                        <span>{{ $ad['badgeText'] }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold tracking-wide bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                        <x-lucide-shield-check class="w-3 h-3" />
                                        <span>{{ $ad['badgeText'] }}</span>
                                    </span>
                                @endif

                                <span class="text-[10px] text-zinc-400 font-medium truncate max-w-[110px]">
                                    {{ $ad['category'] }}
                                </span>
                            </div>

                            {{-- Rating score --}}
                            <div class="flex items-center gap-1 text-[11px] font-bold text-amber-400 shrink-0">
                                <x-lucide-star class="w-3 h-3 fill-amber-400 text-amber-400" />
                                <span>{{ $ad['rating'] }}</span>
                            </div>
                        </div>

                        {{-- Card Body: Business Avatar + Name & Phrase --}}
                        <div class="flex items-center gap-3">
                            <div class="relative shrink-0 w-12 h-12 sm:w-14 sm:h-14 rounded-xl overflow-hidden bg-black/40 border border-white/10 group-hover/card:border-[#ff6b00]/60 transition-colors shadow-inner">
                                <img
                                    src="{{ $ad['image'] }}"
                                    alt="{{ $ad['businessName'] }}"
                                    class="w-full h-full object-cover group-hover/card:scale-110 transition-transform duration-300"
                                    loading="lazy"
                                    onerror="this.onerror=null; this.src='/uploads/food_factory_cover.jpg';"
                                />
                                @if ($ad['isSponsored'])
                                    <div class="absolute inset-0 ring-1 ring-inset ring-[#ff6b00]/30 rounded-xl pointer-events-none"></div>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <h4 class="text-sm sm:text-[15px] font-bold text-white group-hover/card:text-[#ff6b00] transition-colors truncate">
                                    {{ $ad['businessName'] }}
                                </h4>
                                <p class="text-xs text-zinc-300/90 line-clamp-2 leading-snug mt-0.5 font-normal">
                                    {{ $ad['phrase'] }}
                                </p>
                            </div>
                        </div>

                        {{-- Card Footer: Action button --}}
                        <div class="mt-3 pt-2.5 border-t border-white/[0.06] flex items-center justify-between">
                            <span class="text-[11px] font-medium text-zinc-400 group-hover/card:text-zinc-200 transition-colors">
                                {{ $ad['isSponsored'] ? 'Oferta exclusiva' : 'Servicio local' }}
                            </span>

                            <span class="inline-flex items-center gap-1 text-xs font-bold text-[#ff6b00] group-hover/card:translate-x-0.5 transition-transform">
                                <span>Ver negocio</span>
                                <x-lucide-arrow-up-right class="w-3.5 h-3.5" />
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
