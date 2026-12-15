{{-- Tarjeta del directorio. Se usa dentro de un x-for de Alpine con la variable "business".
     Arriba la foto limpia (sin sombras encima) y abajo los datos en un panel aparte. --}}
<div
    @click="window.location.href = business.url"
    x-data="{ get isFavorite() { return $store.favorites.has(business.id) }, get hasCover() { return business.image && ! business.image.includes('servigo-logo') } }"
    :class="business.featured ? 'border-gold/60 ring-1 ring-gold/30' : 'border-white/10 hover:border-white/20'"
    class="relative flex w-full cursor-pointer flex-col overflow-hidden rounded-[1.5rem] border bg-surface shadow-lg transition-all hover:-translate-y-0.5 hover:shadow-xl group"
>
    {{-- Foto del negocio --}}
    <div class="dark relative aspect-[16/11] w-full overflow-hidden bg-raised">
        <img loading="lazy" decoding="async"
            x-show="hasCover"
            :src="business.imageSmall || business.image"
            :alt="business.name"
            x-on:error="$event.target.src = business.image"
            class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
        />
        {{-- Sin foto de portada: fondo suave con el ícono del tipo --}}
        <div x-show="! hasCover" class="flex h-full w-full items-center justify-center bg-gradient-to-br from-[#1f2937] to-[#111827]">
            <x-lucide-store class="h-12 w-12 text-white/15" x-show="business.type === 'commerce'" />
            <x-lucide-wrench class="h-12 w-12 text-white/15" x-show="business.type !== 'commerce'" />
        </div>
        {{-- Sombra mínima solo arriba, para leer las etiquetas --}}
        <div class="pointer-events-none absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-black/45 to-transparent"></div>

        {{-- Tipo y destacado --}}
        <div class="absolute left-3 top-3 flex flex-col items-start gap-1.5">
            <span class="flex items-center gap-1.5 rounded-full bg-black/55 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-white backdrop-blur-md">
                <x-lucide-wrench class="h-3 w-3" x-show="business.type === 'service' || business.type === 'services'" />
                <x-lucide-store class="h-3 w-3" x-show="!(business.type === 'service' || business.type === 'services')" />
                <span x-text="business.type === 'service' || business.type === 'services' ? 'Servicio' : 'Comercio'"></span>
            </span>
            <span x-show="business.featured" class="flex items-center gap-1 rounded-full bg-gold px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-black shadow">
                <x-lucide-star class="h-3 w-3 fill-current" /> Destacado
            </span>
        </div>

        {{-- Favorito --}}
        <button
            @click.stop="$store.favorites.toggle(business.id)"
            :title="isFavorite ? 'Quitar de favoritos' : 'Añadir a favoritos'"
            :class="isFavorite ? 'bg-[#ff0055] text-white' : 'bg-black/45 text-white hover:bg-black/65'"
            class="absolute right-3 top-3 flex h-9 w-9 items-center justify-center rounded-full backdrop-blur-md transition-colors"
        >
            <x-lucide-heart class="h-4.5 w-4.5" x-bind:class="isFavorite ? 'fill-white' : ''" />
        </button>
    </div>

    {{-- Datos --}}
    <div class="relative flex flex-1 flex-col px-4 pb-4">
        {{-- Logo montado sobre el borde de la foto --}}
        <div class="-mt-8 mb-2 flex items-end justify-between gap-2">
            {{-- Logo completo, sin recortar, sobre fondo blanco --}}
            {{-- El cuadro se ensancha si el logo es ancho (hasta 9rem) --}}
            <div class="relative flex h-16 min-w-16 max-w-[9rem] shrink-0 items-center justify-center overflow-hidden rounded-2xl border-4 border-surface bg-[#ffffff] shadow-md">
                <img loading="lazy" decoding="async"
                    :src="business.avatarSmall || business.avatar || '/images/avatar.svg'"
                    :alt="`Logo de ${business.name}`"
                    x-on:error="$event.target.src = business.avatar || `/images/avatar.svg`"
                    class="h-full w-auto max-w-full object-contain p-0.5"
                />
            </div>
            <span
                :class="business.isOpen ? 'text-emerald-500' : 'text-zinc-500'"
                class="mb-1 flex items-center gap-1.5 text-[11px] font-bold"
            >
                <span :class="business.isOpen ? 'bg-emerald-500' : 'bg-zinc-500'" class="h-1.5 w-1.5 rounded-full"></span>
                <span x-text="business.isOpen ? 'Abierto' : 'Cerrado'"></span>
            </span>
        </div>

        <h3 class="flex items-center gap-1.5 text-[16px] font-black leading-tight text-white">
            <span class="line-clamp-1" x-text="business.name"></span>
            <x-lucide-badge-check x-show="business.verified" class="h-4 w-4 shrink-0 text-primary" title="Verificado" />
        </h3>
        <p class="mt-0.5 line-clamp-1 text-[13px] text-zinc-400" x-text="`${business.category} • Yaguará`"></p>

        <div class="mt-2 flex items-center gap-1 text-[13px]">
            <x-lucide-star class="h-4 w-4 fill-gold text-gold" />
            <span class="font-extrabold text-white" x-text="business.rating"></span>
            <span class="text-zinc-500" x-text="business.reviews ? `(${business.reviews} reseñas)` : '(sin reseñas aún)'"></span>
        </div>

        {{-- Botones: ver perfil y contacto directo (cada toque se mide para el negocio) --}}
        <div :class="business.whatsappUrl ? 'grid-cols-2' : 'grid-cols-1'" class="mt-auto grid gap-2 pt-4">
            <button class="flex items-center justify-center rounded-full border border-white/10 bg-raised py-2.5 text-[12px] font-bold text-white transition-colors hover:bg-field">
                <span x-text="business.categoryId === 'comidas_tipicas' ? 'Ver Menú' : business.type === 'commerce' ? 'Ver Catálogo' : 'Ver Perfil'"></span><x-lucide-arrow-right class="ml-1 h-4 w-4" />
            </button>
            <a
                x-show="business.whatsappUrl"
                :href="business.whatsappUrl"
                target="_blank"
                rel="noopener"
                @click.stop
                x-contact="{ business: business.id, type: 'whatsapp' }"
                class="keep-colors flex items-center justify-center rounded-full bg-[#15803d] py-2.5 text-[12px] font-bold text-white transition-colors hover:bg-[#166534]"
            >
                <x-lucide-message-circle class="mr-1 h-4 w-4" /> WhatsApp
            </a>
        </div>
    </div>
</div>
