{{-- Pestaña de reseñas del perfil (usa el estado de providerProfile) --}}

{{-- Summary Ratings Hero Box --}}
<div class="bg-[#151515] border border-white/10 rounded-3xl p-6 sm:p-8">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center">

        {{-- Overall Score --}}
        <div class="text-center md:border-r border-white/10 pr-0 md:pr-6">
            <span class="text-5xl sm:text-6xl font-black text-white tracking-tight block" x-text="averageRating"></span>
            <div class="flex justify-center items-center space-x-1 my-2">
                @foreach ([1, 2, 3, 4, 5] as $s)
                    <x-lucide-star class="w-5 h-5" x-bind:class="{{ $s }} <= Math.round(Number(averageRating)) ? 'text-[#ffcc00] fill-[#ffcc00]' : 'text-gray-600'" />
                @endforeach
            </div>
            <p class="text-xs text-gray-400 font-medium">
                Basado en <span class="text-white font-bold" x-text="`${reviews.length} opiniones`"></span> verificadas
            </p>
            <div class="mt-3 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-green-500/10 border border-green-500/20 text-green-400 text-[11px] font-bold">
                <x-lucide-shield-check class="w-3.5 h-3.5" /> 100% Compradores Verificados
            </div>
        </div>

        {{-- Star Breakdown Bars --}}
        <div class="space-y-2 md:col-span-2">
            <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block mb-3">
                Distribución de Calificaciones en Yaguará:
            </span>
            <template x-for="row in starCounts" :key="row.stars">
                <div class="flex items-center space-x-3 text-xs">
                    <div class="flex items-center space-x-1 w-14 text-gray-300 font-medium flex-shrink-0">
                        <span x-text="row.stars"></span>
                        <x-lucide-star class="w-3.5 h-3.5 text-[#ffcc00] fill-[#ffcc00]" />
                    </div>
                    <div class="flex-1 h-2.5 bg-white/5 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-[#ffcc00] to-[#ff6b00] rounded-full transition-all duration-500" :style="`width: ${row.percent}%`"></div>
                    </div>
                    <span class="w-12 text-right text-gray-500 font-mono text-[11px]" x-text="`${row.count} (${row.percent}%)`"></span>
                </div>
            </template>
        </div>
    </div>

    {{-- Quick Filter Badges --}}
    <div class="mt-6 pt-6 border-t border-white/5 flex flex-wrap items-center gap-2">
        <span class="text-xs text-gray-400 font-bold uppercase tracking-wider mr-2 flex items-center gap-1">
            <x-lucide-filter class="w-3.5 h-3.5 text-[#ff6b00]" /> Filtrar:
        </span>
        <button
            type="button"
            @click="filterStars = 0"
            :class="filterStars === 0 ? 'bg-[#ff6b00] text-white border-[#ff6b00]' : 'bg-[#1f1f24] text-gray-400 border-white/10 hover:text-white'"
            class="text-xs font-bold px-3 py-1.5 rounded-xl border transition-all"
            x-text="`Todas (${reviews.length})`"
        ></button>
        <template x-for="s in [5, 4, 3, 2, 1]" :key="s">
            <button
                x-show="countFor(s) > 0"
                type="button"
                @click="filterStars = s"
                :class="filterStars === s ? 'bg-[#ff6b00] text-white border-[#ff6b00]' : 'bg-[#1f1f24] text-gray-400 border-white/10 hover:text-white'"
                class="text-xs font-bold px-3 py-1.5 rounded-xl border transition-all flex items-center gap-1"
            >
                <span x-text="s"></span>
                <x-lucide-star class="w-3 h-3 fill-current" />
                <span x-text="`(${countFor(s)})`"></span>
            </button>
        </template>
    </div>
</div>

{{-- Formulario para Agregar Reseña --}}
<div class="bg-[#151515] border border-white/10 rounded-3xl p-6 sm:p-8">
    <div class="flex items-center space-x-3 mb-4">
        <div class="w-10 h-10 rounded-2xl bg-[#ff6b00]/20 flex items-center justify-center text-[#ff6b00]">
            <x-lucide-message-square-plus class="w-5 h-5" />
        </div>
        <div>
            <h3 class="text-base sm:text-lg font-bold text-white leading-tight">
                ¿Has comprado o recibido atención de {{ $business->name }}?
            </h3>
            <p class="text-xs text-gray-400 mt-0.5">
                Comparte tu experiencia para ayudar a más vecinos y visitantes de Yaguará
            </p>
        </div>
    </div>

    @if (session('review_published'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" class="mb-4 p-3.5 rounded-2xl bg-green-500/10 border border-green-500/30 text-green-400 text-xs font-bold flex items-center gap-2 animate-in fade-in">
            <x-lucide-check-circle-2 class="w-4 h-4 flex-shrink-0" />
            ¡Muchas gracias! Tu reseña y calificación han sido publicadas exitosamente.
        </div>
    @endif

    @error('comment')
        <div class="mb-4 p-3.5 rounded-2xl bg-red-500/10 border border-red-500/30 text-red-400 text-xs font-bold">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('reviews.store', $business) }}" @submit="submitReview($event)" class="space-y-4">
        @csrf
        <input type="hidden" name="rating" :value="newRating">

        {{-- Star Rating Selector --}}
        <div>
            <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">
                Tu Calificación:
            </label>
            <div class="flex items-center space-x-2">
                @foreach ([1, 2, 3, 4, 5] as $starVal)
                    <button
                        type="button"
                        @click="newRating = {{ $starVal }}"
                        class="p-1 hover:scale-110 transition-transform focus:outline-none"
                    >
                        <x-lucide-star class="w-7 h-7" x-bind:class="{{ $starVal }} <= newRating ? 'text-[#ffcc00] fill-[#ffcc00]' : 'text-gray-600 hover:text-gray-400'" />
                    </button>
                @endforeach
                <span class="ml-2 text-xs font-bold text-[#ffcc00] bg-[#ffcc00]/10 px-2.5 py-1 rounded-lg border border-[#ffcc00]/20" x-text="ratingLabel"></span>
            </div>
        </div>

        {{-- Review Text --}}
        <div>
            <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">
                Tu Opinión o Reseña:
            </label>
            <textarea
                required
                rows="3"
                name="comment"
                x-model="newComment"
                placeholder="Cuéntanos cómo te pareció la calidad del producto/servicio, la puntualidad, la atención y el empaque..."
                class="w-full bg-[#202024] border border-white/10 rounded-2xl p-3.5 text-xs sm:text-sm text-white placeholder-gray-500 focus:outline-none focus:border-[#ff6b00] focus:ring-1 focus:ring-[#ff6b00]/30 transition-all"
            ></textarea>
        </div>

        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pt-1">
            <div class="text-[11px] text-gray-400 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-green-400"></span>
                Publicarás como: <strong class="text-gray-200">{{ auth()->user()?->name ?? 'Carlos Mendoza' }}</strong>
            </div>
            <button
                type="submit"
                :disabled="!newComment.trim() || isSubmitting"
                class="bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:opacity-95 disabled:opacity-40 disabled:cursor-not-allowed text-white font-extrabold text-xs px-5 py-2.5 rounded-xl shadow-lg shadow-[#ff6b00]/25 flex items-center gap-1.5 transition-all"
            >
                <x-lucide-send class="w-3.5 h-3.5" />
                <span x-text="isSubmitting ? 'Publicando...' : 'Publicar Mi Reseña'"></span>
            </button>
        </div>
    </form>
</div>

{{-- List of Reviews --}}
<div class="space-y-4">
    <div class="flex items-center justify-between px-1">
        <h3 class="text-sm font-extrabold text-white uppercase tracking-wider flex items-center gap-2">
            <x-lucide-award class="w-4 h-4 text-[#ff6b00]" />
            <span x-text="`Opiniones de Clientes (${filteredReviews.length})`"></span>
        </h3>
        <span class="text-xs text-gray-500">
            Ordenadas por más recientes
        </span>
    </div>

    <div x-show="filteredReviews.length === 0" class="mb-0! bg-[#151515] border border-white/5 rounded-3xl p-10 text-center text-gray-500">
        No hay reseñas que coincidan con el filtro seleccionado.
    </div>

    <template x-for="rev in filteredReviews" :key="rev.id">
        <div class="bg-[#151515] border border-white/10 rounded-3xl p-5 sm:p-6 space-y-3.5 hover:border-white/20 transition-colors shadow-sm">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center space-x-3">
                    <img loading="lazy" decoding="async"
                        :src="rev.avatar"
                        :alt="rev.author"
                        x-on:error="$event.target.src = `https://i.pravatar.cc/100?img=${(rev.id % 60) + 1}`"
                        class="w-11 h-11 rounded-2xl object-cover border border-white/10 bg-[#222]"
                    />
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="font-bold text-white text-sm block" x-text="rev.author"></span>
                            <span x-show="rev.verifiedPurchase" class="inline-flex items-center text-[10px] text-green-400 font-bold bg-green-500/10 px-2 py-0.5 rounded-full border border-green-500/20">
                                <x-lucide-shield-check class="w-3 h-3 mr-1" /> Compra Verificada
                            </span>
                        </div>
                        <span class="text-[11px] text-gray-500 block mt-0.5" x-text="rev.date"></span>
                    </div>
                </div>

                {{-- Star Rating Badge --}}
                <div class="flex items-center space-x-1 bg-[#1c1c22] border border-white/10 px-2.5 py-1 rounded-xl flex-shrink-0">
                    <x-lucide-star class="w-3.5 h-3.5 text-[#ffcc00] fill-[#ffcc00]" />
                    <span class="text-xs font-black text-white" x-text="`${rev.rating}.0`"></span>
                </div>
            </div>

            {{-- Review Text --}}
            <p class="text-xs sm:text-sm text-gray-300 leading-relaxed pl-1" x-text="`&quot;${rev.comment}&quot;`"></p>

            {{-- Footer Actions --}}
            <div class="pt-2 border-t border-white/5 flex items-center justify-between text-xs text-gray-500">
                <span class="text-[11px]">Experiencia certificada en Yaguará</span>
                <button
                    type="button"
                    @click="toggleLike(rev)"
                    :class="rev.isLiked
                        ? 'bg-[#ff6b00]/10 border-[#ff6b00]/30 text-[#ff6b00]'
                        : 'bg-white/5 border-white/5 hover:bg-white/10 text-gray-400 hover:text-white'"
                    class="flex items-center space-x-1.5 px-3 py-1 rounded-lg border transition-all text-xs font-semibold"
                >
                    <x-lucide-thumbs-up class="w-3.5 h-3.5" x-bind:class="rev.isLiked ? 'fill-current' : ''" />
                    <span x-text="rev.likes > 0 ? `Útil (${rev.likes})` : '¿Te fue útil?'"></span>
                </button>
            </div>
        </div>
    </template>
</div>
