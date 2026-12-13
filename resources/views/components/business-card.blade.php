@props(['compact' => false])

<article class="sg-card">
    <a :href="business.url">
        <div class="sg-photo">
            <img :src="business.image || business.avatar || '/images/avatar.svg'" :alt="business.name"
                x-on:error.once="$el.src = business.avatar || '/images/avatar.svg'" @unless ($compact) loading="lazy" @endunless>
            @unless ($compact)
                <span x-show="business.featured" class="sg-featured">Destacado</span>
            @endunless
        </div>
        <div class="sg-details">
            <h3>
                <span class="truncate" x-text="business.name"></span>
                <x-lucide-badge-check x-show="business.verified" class="size-5 shrink-0 text-primary" aria-label="Verificado" />
            </h3>
            <div class="sg-score">
                <span class="sg-stars" aria-hidden="true" :style="{ '--score': (Number(business.rating) || 0) * 20 + '%' }">★★★★★</span>
                <span x-text="business.reviews ? business.rating + ' (' + business.reviews + ')' : 'Nuevo'"></span>
            </div>
            <p class="truncate" x-text="[business.category, business.location].filter(Boolean).join(' · ')"></p>
            @unless ($compact)
                <div class="mt-2 text-xs font-semibold" :class="business.isOpen ? 'text-emerald-300' : 'text-red-300'"
                    x-text="(business.type === 'service' ? 'Servicio' : 'Comercio') + (business.isOpen ? ' · Abierto' : ' · Cerrado')"></div>
            @endunless
        </div>
    </a>
    <button class="sg-heart" :aria-label="'Favorito: ' + business.name" :aria-pressed="$store.favorites.ids.includes(business.id)" @click="$store.favorites.toggle(business.id)">
        <x-lucide-heart />
    </button>
    @unless ($compact)
        <div class="sg-card-links">
            <a :href="business.url" x-text="business.categoryId === 'comidas_tipicas' ? 'Ver menú' : business.type === 'commerce' ? 'Ver catálogo' : 'Ver perfil'"></a>
            <a x-show="business.whatsappUrl" :href="business.whatsappUrl" target="_blank" rel="noopener"
                x-contact="{ business: business.id, type: 'whatsapp' }">WhatsApp</a>
        </div>
    @endunless
</article>
