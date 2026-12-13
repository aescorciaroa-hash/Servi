{{-- Tarjeta del directorio. Se usa dentro de un x-for de Alpine con la variable "business" --}}
<div
    @click="window.location.href = business.url"
    x-data="{ isFavorite: false }"
    :class="business.featured ? 'border-[#ff6b00]/60 shadow-[0_0_30px_-8px_rgba(255,107,0,0.55)]' : 'border-white/10 hover:border-white/20'"
    class="dark relative rounded-[1.5rem] overflow-hidden border transition-all group cursor-pointer shadow-2xl flex flex-col aspect-[4/5] w-full"
>
    {{-- Type Badge: Servicio vs Comercio --}}
    <div class="absolute top-4 left-4 z-20">
        <span
            :class="business.type === 'service' || business.type === 'services'
                ? 'bg-blue-950/80 border-blue-400/40 text-blue-300'
                : 'bg-amber-950/80 border-amber-400/40 text-amber-300'"
            class="px-2.5 py-1 rounded-full backdrop-blur-md border text-[10px] font-black uppercase tracking-wider flex items-center gap-1.5 shadow-lg"
        >
            <template x-if="business.type === 'service' || business.type === 'services'">
                <span class="contents">
                    <x-lucide-wrench class="w-3 h-3 text-blue-300" />
                    <span>Servicio</span>
                </span>
            </template>
            <template x-if="!(business.type === 'service' || business.type === 'services')">
                <span class="contents">
                    <x-lucide-store class="w-3 h-3 text-amber-300" />
                    <span>Comercio</span>
                </span>
            </template>
        </span>
    </div>

    {{-- Destacado (pagado con saldo) --}}
    <div x-show="business.featured" class="absolute top-14 left-4 z-20">
        <span class="px-2.5 py-1 rounded-full bg-[#ff6b00] text-white text-[10px] font-black uppercase tracking-wider flex items-center gap-1 shadow-lg">
            <x-lucide-star class="w-3 h-3 fill-white" /> Destacado
        </span>
    </div>

    {{-- Favorite Button --}}
    <button
        @click.stop="isFavorite = !isFavorite"
        :title="isFavorite ? 'Quitar de favoritos' : 'Añadir a favoritos'"
        :class="isFavorite
            ? 'bg-[#ff0055] text-white border border-[#ff0055]'
            : 'bg-black/40 text-white/70 border border-white/20 hover:bg-black/60 hover:text-[#ff0055] hover:border-[#ff0055]/50'"
        class="absolute top-4 right-4 z-20 w-10 h-10 rounded-full flex items-center justify-center backdrop-blur-md transition-all shadow-lg"
    >
        <x-lucide-heart class="w-5 h-5 transition-colors" x-bind:class="isFavorite ? 'fill-white' : ''" />
    </button>

    {{-- Full Background Image --}}
    <div class="absolute inset-0 w-full h-full bg-surface">
        <img loading="lazy" decoding="async"
            :src="business.image"
            :alt="business.name"
            x-on:error="$event.target.src = `https://picsum.photos/seed/${business.id}/400/600`"
            class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-700"
        />
        {{-- Gradients for readability --}}
        <div class="absolute inset-0 bg-gradient-to-t from-black via-black/40 to-transparent pointer-events-none"></div>
        <div class="absolute inset-0 bg-gradient-to-b from-black/20 to-transparent pointer-events-none"></div>
    </div>

    {{-- Content Area - Pushed to bottom --}}
    <div class="relative z-10 px-4 pb-3.5 pt-9 flex-1 flex flex-col justify-end">
        {{-- Avatar at top --}}
        <div class="mb-2 relative w-max">
            <div class="absolute inset-0 rounded-full bg-gradient-to-b from-[#b38728] to-[#fdc536] p-[2px]">
                <div class="w-full h-full bg-surface rounded-full"></div>
            </div>
            <img loading="lazy" decoding="async"
                :src="business.avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=100'"
                alt="Avatar"
                x-on:error="$event.target.src = `https://i.pravatar.cc/100?img=${Math.floor(Math.random() * 70) + 1}`"
                class="relative w-[68px] h-[68px] rounded-full object-cover border-[3px] border-transparent shadow-[0_4px_15px_rgba(0,0,0,0.6)]"
            />
        </div>

        {{-- Info Container --}}
        <div class="flex flex-col gap-1.5">
            <h3 class="text-[16px] font-black text-[#ff8c00] leading-tight drop-shadow-md" x-text="business.name"></h3>

            <p class="text-[13px] text-gray-300 font-medium drop-shadow-sm" x-text="`${business.category} • Yaguará`"></p>

            {{-- Metrics --}}
            <div class="bg-black/40 backdrop-blur-md rounded-xl px-3.5 py-1.5 flex items-center justify-between border border-white/10 shadow-inner">
                <div class="flex items-center">
                    <x-lucide-star class="w-4 h-4 text-[#ffcc00] fill-[#ffcc00] mr-1.5 drop-shadow" />
                    <span class="font-extrabold text-white text-[17px] drop-shadow" x-text="business.rating"></span>
                    <span class="text-gray-400 ml-1 font-medium text-[13px]" x-text="`(${business.reviews})`"></span>
                </div>
                <div class="flex items-center gap-1.5">
                    <div x-show="business.verified" class="flex items-center px-2 py-0.5 rounded-full bg-black/50 backdrop-blur-sm border border-[#ffcc00]/50 text-[#ffcc00] text-[10px] font-black uppercase tracking-wider">
                        <x-lucide-shield-check class="w-3 h-3 mr-1 fill-[#ffcc00] text-black" />
                        VERIFICADO
                    </div>
                    <div
                        :class="business.isOpen ? 'border-green-500/50 text-green-400' : 'border-red-500/50 text-red-400'"
                        class="flex items-center px-2 py-0.5 rounded-full bg-black/50 backdrop-blur-sm border text-[10px] font-black uppercase tracking-wider"
                    >
                        <span :class="business.isOpen ? 'bg-green-400 animate-pulse shadow-[0_0_8px_rgba(74,222,128,0.6)]' : 'bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.6)]'" class="w-1.5 h-1.5 rounded-full mr-1.5"></span>
                        <span x-text="business.isOpen ? 'ABIERTO' : 'CERRADO'"></span>
                    </div>
                </div>
            </div>

            {{-- Botones: ver perfil y contacto directo (cada toque se mide para el negocio) --}}
            <div :class="business.whatsappUrl ? 'grid-cols-2' : 'grid-cols-1'" class="grid gap-1.5 mt-1">
                <button class="bg-field/80 backdrop-blur-sm hover:bg-field text-white text-[12px] font-bold py-2.5 rounded-full flex items-center justify-center transition-colors border border-white/10">
                    <span x-text="business.categoryId === 'comidas_tipicas' ? 'Ver Menú' : business.type === 'commerce' ? 'Ver Catálogo' : 'Ver Perfil'"></span><x-lucide-arrow-right class="w-4 h-4 ml-1" />
                </button>
                <a
                    x-show="business.whatsappUrl"
                    :href="business.whatsappUrl"
                    target="_blank"
                    rel="noopener"
                    @click.stop
                    x-contact="{ business: business.id, type: 'whatsapp' }"
                    class="bg-[#25D366] hover:bg-[#1ebe5b] text-white text-[12px] font-bold py-2.5 rounded-full flex items-center justify-center transition-all shadow-[0_0_20px_rgba(37,211,102,0.35)]"
                >
                    <x-lucide-message-circle class="w-4 h-4 mr-1" /> WhatsApp
                </a>
            </div>
        </div>
    </div>
</div>
